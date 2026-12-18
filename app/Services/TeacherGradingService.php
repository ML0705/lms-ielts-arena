<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\AnswerFillBlank;
use App\Models\AnswerFillBlankDetail;
use App\Models\AnswerMultipleChoice;
use App\Models\AnswerSpeaking;
use App\Models\AnswerWriting;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Models\Feedback;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * [M4 - Người 4] Quy trình 2.1.13: Danh sách bài nộp chờ chấm, chấm bài tự luận/nói,
 * ghi lịch sử chấm điểm, gửi thông báo + email kết quả và cập nhật Đủ/Thiếu bài.
 */
class TeacherGradingService
{
    public function __construct(
        private NotificationService $notifications,
        private AssignmentStatusService $assignmentStatus,
        private DeadlineService $deadlines,
    ) {}

    public function listSubmissions(CourseClass $class, AssignmentDistribution $distribution, ?string $statusFilter = null): array
    {
        $distribution->loadMissing('assignment', 'lessonSession', 'type');
        abort_unless((int) $distribution->lessonSession?->course_class_id === (int) $class->id, 404);

        $allSubmissions = Submission::where('assignment_distribution_id', $distribution->id)
            ->whereNotNull('submission_time')
            ->with('user')
            ->orderByRaw("CASE WHEN status IN ('submitted', 'Chờ chấm') THEN 0 ELSE 1 END")
            ->orderByDesc('submission_time')
            ->get();

        $pendingCount = $allSubmissions->filter(
            fn (Submission $s) => ! in_array($s->status, ['graded', 'Đã chấm'], true)
        )->count();
        $gradedCount = $allSubmissions->count() - $pendingCount;

        $submissions = match ($statusFilter) {
            'pending' => $allSubmissions->filter(fn (Submission $s) => ! in_array($s->status, ['graded', 'Đã chấm'], true))->values(),
            'graded' => $allSubmissions->filter(fn (Submission $s) => in_array($s->status, ['graded', 'Đã chấm'], true))->values(),
            default => $allSubmissions,
        };

        // Học viên chưa nộp: học viên của lớp (trừ Hủy) chưa có bài nộp nào cho lượt giao bài này
        $submittedUserIds = $allSubmissions->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->all();
        $notSubmitted = $class->students()
            ->wherePivot('status', '!=', ClassMemberStatus::Huy->value)
            ->orderBy('users.name')
            ->get()
            ->reject(fn (User $u) => in_array((int) $u->id, $submittedUserIds, true))
            ->map(function (User $u) use ($class, $distribution) {
                $deadline = $this->deadlines->forStudent($distribution, (int) $u->id);
                $memberStatus = (string) $u->pivot->status;
                if ($memberStatus === ClassMemberStatus::BaoLuu->value || $this->deadlines->inReservation($class, (int) $u->id, now())) {
                    $state = 'Đang bảo lưu';
                } elseif ($this->deadlines->hasPending($distribution, (int) $u->id)) {
                    $state = 'Chờ duyệt gia hạn';
                } elseif (now()->gt($deadline)) {
                    $state = 'Quá hạn';
                } else {
                    $state = 'Chưa nộp';
                }

                return (object) [
                    'user' => $u,
                    'member_status' => $memberStatus,
                    'deadline' => $deadline,
                    'state' => $state,
                ];
            })
            ->values();

        $feedbackMeta = [];
        if ($allSubmissions->isNotEmpty()) {
            $submissionIds = $allSubmissions->pluck('id');
            $userMap = $allSubmissions->pluck('user_id', 'id');

            $feedbackRows = Feedback::whereIn('submission_id', $submissionIds)
                ->get(['submission_id', 'user_id', 'is_read']);

            foreach ($feedbackRows->groupBy('submission_id') as $subId => $items) {
                $studentId = (int) ($userMap[$subId] ?? 0);
                $feedbackMeta[$subId] = [
                    'has_feedback' => $items->isNotEmpty(),
                    'has_unread' => $items->contains(
                        fn ($fb) => (int) $fb->user_id === $studentId && (int) $fb->is_read === 0
                    ),
                ];
            }
        }

        return [
            'class' => $class,
            'distribution' => $distribution,
            'submissions' => $submissions,
            'totalSubmissions' => $allSubmissions->count(),
            'pendingCount' => $pendingCount,
            'gradedCount' => $gradedCount,
            'notSubmitted' => $notSubmitted,
            'notSubmittedCount' => $notSubmitted->count(),
            'statusFilter' => $statusFilter ?? 'all',
            'feedbackMeta' => $feedbackMeta,
            'isClassEnded' => $class->status === config('lms.class_status_ended'),
        ];
    }

    public function gradeFormData(CourseClass $class, Submission $submission): array
    {
        $submission->loadMissing([
            'user',
            'assignmentDistribution.lessonSession',
            'assignmentDistribution.assignment.passages.skill',
            'assignmentDistribution.assignment.passages.questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'assignmentDistribution.assignment.passages.questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
            'assignmentDistribution.assignment.questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'assignmentDistribution.assignment.questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
        ]);

        $distribution = $submission->assignmentDistribution;
        abort_unless((int) $distribution?->lessonSession?->course_class_id === (int) $class->id, 404);

        $questions = $this->collectQuestions($distribution);

        // Bảo đảm luôn có bản ghi AnswerWriting / AnswerSpeaking cho mỗi câu để giáo viên nhập điểm
        foreach ($questions as $question) {
            if ($question->question_type === 'writing') {
                AnswerWriting::firstOrCreate(
                    ['submission_id' => $submission->id, 'question_id' => $question->id],
                    ['essay_content' => '', 'word_count' => 0]
                );
            } elseif ($question->question_type === 'speaking') {
                AnswerSpeaking::firstOrCreate(
                    ['submission_id' => $submission->id, 'question_id' => $question->id],
                    ['audio_file_path' => '', 'duration_seconds' => null]
                );
            }
        }

        $mcAnswers = AnswerMultipleChoice::where('submission_id', $submission->id)->get()->keyBy('question_id');
        $fbAnswers = AnswerFillBlank::where('submission_id', $submission->id)->get()->keyBy('question_id');

        $fbDetails = [];
        if ($fbAnswers->isNotEmpty()) {
            $fbDetails = AnswerFillBlankDetail::whereIn('answer_fill_blank_id', $fbAnswers->pluck('id'))
                ->get()
                ->groupBy('answer_fill_blank_id');
        }

        $writingAnswers = AnswerWriting::where('submission_id', $submission->id)->get()->keyBy('question_id');
        $speakingAnswers = AnswerSpeaking::where('submission_id', $submission->id)->get()->keyBy('question_id');
        $passages = $this->buildPassages($distribution);
        $isClassEnded = $class->status === config('lms.class_status_ended');
        $isRegrading = in_array($submission->status, ['graded', 'Đã chấm'], true);
        $gradeHistories = DB::table('grade_histories')
            ->where('submission_id', $submission->id)
            ->orderByDesc('changed_at')
            ->get();

        return compact(
            'class',
            'distribution',
            'submission',
            'passages',
            'questions',
            'mcAnswers',
            'fbAnswers',
            'fbDetails',
            'writingAnswers',
            'speakingAnswers',
            'isClassEnded',
            'isRegrading',
            'gradeHistories'
        );
    }

    /**
     * @throws DomainException
     * @throws ValidationException
     */
    public function gradeSubmission(CourseClass $class, Submission $submission, User $teacher, array $input): Submission
    {
        if ($class->status === config('lms.class_status_ended')) {
            throw new DomainException('Lớp học đã phê duyệt tổng kết, không thể sửa điểm.');
        }

        $submission->loadMissing('user', 'assignmentDistribution.lessonSession', 'assignmentDistribution.assignment');
        $distribution = $submission->assignmentDistribution;
        abort_unless((int) $distribution?->lessonSession?->course_class_id === (int) $class->id, 404);

        $isRegrading = in_array($submission->status, ['graded', 'Đã chấm'], true);
        $writingRows = AnswerWriting::where('submission_id', $submission->id)->get()->keyBy('id');
        $speakingRows = AnswerSpeaking::where('submission_id', $submission->id)->get()->keyBy('id');

        $rules = [
            'teacher_comment' => 'nullable|string|max:2000',
            'reason' => 'nullable|string|max:500',
        ];
        $messages = [];
        foreach ($writingRows as $ansId => $row) {
            $rules["writing_scores.{$ansId}"] = 'required|numeric|min:0|max:9';
            $messages["writing_scores.{$ansId}.required"] = 'Vui lòng nhập điểm cho câu Writing này.';
            $messages["writing_scores.{$ansId}.numeric"] = 'Điểm Writing phải là số hợp lệ.';
            $messages["writing_scores.{$ansId}.min"] = 'Điểm Writing phải nằm trong khoảng từ 0 đến 9.';
            $messages["writing_scores.{$ansId}.max"] = 'Điểm Writing không được vượt quá thang điểm tối đa (9.0).';
        }
        foreach ($speakingRows as $ansId => $row) {
            $rules["speaking_scores.{$ansId}"] = 'required|numeric|min:0|max:9';
            $messages["speaking_scores.{$ansId}.required"] = 'Vui lòng nhập điểm cho câu Speaking này.';
            $messages["speaking_scores.{$ansId}.numeric"] = 'Điểm Speaking phải là số hợp lệ.';
            $messages["speaking_scores.{$ansId}.min"] = 'Điểm Speaking phải nằm trong khoảng từ 0 đến 9.';
            $messages["speaking_scores.{$ansId}.max"] = 'Điểm Speaking không được vượt quá thang điểm tối đa (9.0).';
        }

        $validator = Validator::make($input, $rules, $messages);
        $validated = $validator->validate();

        // Khi sửa điểm (2.1.14 Luồng phụ 6.1): điểm mới phải khác điểm cũ (ít nhất 1 câu thay đổi)
        if ($isRegrading && ($writingRows->isNotEmpty() || $speakingRows->isNotEmpty())) {
            $hasAnyChange = false;
            foreach ($writingRows as $ansId => $row) {
                $old = $row->teacher_score !== null ? (float) $row->teacher_score : null;
                $new = (float) $validated['writing_scores'][$ansId];
                if ($old === null || $old !== $new) {
                    $hasAnyChange = true;
                    break;
                }
            }
            if (! $hasAnyChange) {
                foreach ($speakingRows as $ansId => $row) {
                    $old = $row->teacher_score !== null ? (float) $row->teacher_score : null;
                    $new = (float) $validated['speaking_scores'][$ansId];
                    if ($old === null || $old !== $new) {
                        $hasAnyChange = true;
                        break;
                    }
                }
            }

            if (! $hasAnyChange) {
                $errorKey = $writingRows->isNotEmpty()
                    ? 'writing_scores.' . $writingRows->keys()->first()
                    : 'speaking_scores.' . $speakingRows->keys()->first();

                throw ValidationException::withMessages([
                    $errorKey => 'Điểm mới trùng với điểm cũ. Vui lòng nhập điểm khác để lưu thay đổi.',
                ]);
            }
        }

        // Điểm trước khi lưu, dùng cho thông báo sửa điểm (chấm lại)
        $previousGrades = [
            'Writing' => $submission->writing_grade !== null ? (float) $submission->writing_grade : null,
            'Speaking' => $submission->speaking_grade !== null ? (float) $submission->speaking_grade : null,
            'Overall' => $submission->total_grade !== null ? (float) $submission->total_grade : null,
        ];

        DB::transaction(function () use ($submission, $teacher, $writingRows, $speakingRows, $validated) {
            $oldOverall = $submission->total_grade !== null ? (float) $submission->total_grade : null;
            $now = now();

            if ($writingRows->isNotEmpty()) {
                foreach ($writingRows as $ansId => $row) {
                    $oldScore = $row->teacher_score !== null ? (float) $row->teacher_score : null;
                    $newScore = (float) $validated['writing_scores'][$ansId];

                    $row->update(['teacher_score' => $newScore]);

                    if ($oldScore === null || $oldScore !== $newScore) {
                        DB::table('grade_histories')->insert([
                            'old_grade' => $oldScore ?? 0,
                            'new_grade' => $newScore,
                            'changed_at' => $now,
                            'reason' => $oldScore === null ? 'Chấm điểm lần đầu' : ($validated['reason'] ?? 'Cập nhật điểm sau phản hồi'),
                            'question_id' => $row->question_id,
                            'submission_id' => $submission->id,
                            'user_id' => $teacher->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }

                $avgWriting = AnswerWriting::where('submission_id', $submission->id)->avg('teacher_score');
                $submission->writing_grade = $avgWriting !== null ? round((float) $avgWriting, 2) : null;
            }

            if ($speakingRows->isNotEmpty()) {
                foreach ($speakingRows as $ansId => $row) {
                    $oldScore = $row->teacher_score !== null ? (float) $row->teacher_score : null;
                    $newScore = (float) $validated['speaking_scores'][$ansId];

                    $row->update(['teacher_score' => $newScore]);

                    if ($oldScore === null || $oldScore !== $newScore) {
                        DB::table('grade_histories')->insert([
                            'old_grade' => $oldScore ?? 0,
                            'new_grade' => $newScore,
                            'changed_at' => $now,
                            'reason' => $oldScore === null ? 'Chấm điểm lần đầu' : ($validated['reason'] ?? 'Cập nhật điểm sau phản hồi'),
                            'question_id' => $row->question_id,
                            'submission_id' => $submission->id,
                            'user_id' => $teacher->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }

                $avgSpeaking = AnswerSpeaking::where('submission_id', $submission->id)->avg('teacher_score');
                $submission->speaking_grade = $avgSpeaking !== null ? round((float) $avgSpeaking, 2) : null;
            }

            $submission->total_grade = IeltsScoreService::calculateOverall([
                $submission->listening_grade,
                $submission->reading_grade,
                $submission->writing_grade,
                $submission->speaking_grade,
            ]);
            $submission->status = 'graded';
            $submission->teacher_comment = $validated['teacher_comment'] ?? null;
            $submission->save();

            if ($oldOverall !== null && $oldOverall !== (float) $submission->total_grade) {
                DB::table('grade_histories')->insert([
                    'old_grade' => $oldOverall,
                    'new_grade' => $submission->total_grade,
                    'changed_at' => $now,
                    'reason' => $validated['reason'] ?? 'Cập nhật điểm Overall sau phản hồi',
                    'question_id' => null,
                    'submission_id' => $submission->id,
                    'user_id' => $teacher->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        // Cập nhật lại trạng thái Đủ/Thiếu bài nếu bài đã qua hạn của học viên
        if ($distribution) {
            $this->assignmentStatus->evaluate($distribution, $submission->user_id);
        }

        if ($submission->user) {
            $title = $distribution?->assignment?->title ?? 'Bài tập';
            $overallText = $submission->total_grade !== null ? number_format((float) $submission->total_grade, 1) : '0.0';
            $commentPart = filled($submission->teacher_comment)
                ? " Nhận xét: {$submission->teacher_comment}"
                : '';

            if ($isRegrading) {
                // Thông báo sửa điểm: nêu rõ học viên đã được sửa điểm, điểm cũ -> điểm mới và lý do
                $fmt = fn ($v) => $v !== null ? number_format((float) $v, 1) : '—';
                $newGrades = [
                    'Writing' => $submission->writing_grade,
                    'Speaking' => $submission->speaking_grade,
                    'Overall' => $submission->total_grade,
                ];
                $changes = [];
                foreach ($newGrades as $label => $newValue) {
                    $oldValue = $previousGrades[$label];
                    if ($newValue === null && $oldValue === null) {
                        continue;
                    }
                    if ($label !== 'Overall' && $oldValue !== null && $newValue !== null && (float) $oldValue === (float) $newValue) {
                        continue;
                    }
                    $changes[] = "{$label}: {$fmt($oldValue)} → {$fmt($newValue)}";
                }
                $reasonText = filled($validated['reason'] ?? null) ? " Lý do: {$validated['reason']}." : '';

                $notifyTitle = 'Bạn đã được sửa điểm: ' . $title;
                $notifyContent = "Bạn đã được giáo viên sửa điểm bài {$title} (Lượt #{$submission->attempt_number}). "
                    . implode('; ', $changes) . '.' . $reasonText . $commentPart;
            } else {
                $notifyTitle = 'Kết quả chấm bài: ' . $title;
                $notifyContent = "Bài {$title} đã được giáo viên chấm điểm. Overall: {$overallText}.{$commentPart}";
            }

            $this->notifications->send(
                $notifyTitle,
                $notifyContent,
                $submission->user,
                $teacher->id,
                'grade_updated',
                email: true,
                meta: [
                    'class_id' => $class->id,
                    'distribution_id' => $distribution?->id,
                    'submission_id' => $submission->id,
                ]
            );
        }

        return $submission;
    }

    public function streamSpeakingAudio(CourseClass $class, Submission $submission, AnswerSpeaking $answerSpeaking)
    {
        $submission->loadMissing('assignmentDistribution.lessonSession');
        abort_unless(
            (int) $submission->assignmentDistribution?->lessonSession?->course_class_id === (int) $class->id
                && (int) $answerSpeaking->submission_id === (int) $submission->id,
            404
        );

        $path = $answerSpeaking->audio_file_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    private function collectQuestions(AssignmentDistribution $distribution): Collection
    {
        $passages = $distribution->assignment?->passages ?? collect();
        if ($passages->isNotEmpty()) {
            return $passages->flatMap(fn ($passage) => $passage->questions)->values();
        }

        return $distribution->assignment?->questions ?? collect();
    }

    private function buildPassages(AssignmentDistribution $distribution): Collection
    {
        $assignment = $distribution->assignment;
        $passages = $assignment?->passages ?? collect();

        if ($passages->isEmpty() && $assignment && $assignment->questions->isNotEmpty()) {
            return collect([(object) [
                'id' => 0,
                'order_number' => 1,
                'section' => 'Chung',
                'title' => null,
                'content' => null,
                'file_path' => $assignment->file_path,
                'skill_id' => $assignment->questions->first()->skill_id,
                'skill' => $assignment->questions->first()->skill,
                'questions' => $assignment->questions,
            ]]);
        }

        return $passages;
    }
}
