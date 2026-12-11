<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\AnswerFillBlank;
use App\Models\AnswerFillBlankDetail;
use App\Models\AnswerMultipleChoice;
use App\Models\AnswerSpeaking;
use App\Models\AnswerWriting;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\CourseClass;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * [M4 - Người 4] Quy trình 2.1.12: Làm bài tập, đồng hồ theo hạn riêng, nộp bài & chấm tự động Listening/Reading.
 */
class StudentExamService
{
    public const SUBMIT_MANUAL = 'Học viên nộp';
    public const SUBMIT_TIMEOUT = 'Tự động - hết giờ';
    public const SUBMIT_EXIT = 'Tự động - thoát màn hình';

    public const ALLOWED_SUBMIT_METHODS = [
        self::SUBMIT_MANUAL,
        self::SUBMIT_TIMEOUT,
        self::SUBMIT_EXIT,
    ];

    public function __construct(
        private DeadlineService $deadlines,
        private ExtensionService $extensions,
        private NotificationService $notifications,
    ) {}

    public function listDistributions(CourseClass $class, User $student): array
    {
        $distributions = AssignmentDistribution::whereHas('lessonSession', function ($query) use ($class) {
            $query->where('course_class_id', $class->id);
        })
            ->with([
                'assignment',
                'type',
                'lessonSession',
                'submissions' => fn ($q) => $q->where('user_id', $student->id)->whereNotNull('submission_time'),
            ])
            ->orderByDesc('open_time')
            ->get();

        $studentDeadlines = [];
        foreach ($distributions as $dist) {
            $studentDeadlines[$dist->id] = $this->deadlines->forStudent($dist, $student->id);
        }

        return [
            'distributions' => $distributions,
            'studentDeadlines' => $studentDeadlines,
        ];
    }

    public function detailData(CourseClass $class, AssignmentDistribution $distribution, User $student): array
    {
        $distribution->loadMissing(['assignment', 'type', 'lessonSession']);
        $this->assertDistributionInClass($class, $distribution);

        $submissions = Submission::where('user_id', $student->id)
            ->where('assignment_distribution_id', $distribution->id)
            ->whereNotNull('submission_time')
            ->orderBy('attempt_number', 'asc')
            ->get();

        $studentDeadline = $this->deadlines->forStudent($distribution, $student->id);
        $canRequestExtension = $this->extensions->canRequest($distribution, $student);
        $canRevealAnswers = $this->deadlines->canRevealAnswers($distribution);

        $extensions = AssignmentExtension::where('assignment_distribution_id', $distribution->id)
            ->where('user_id', $student->id)
            ->orderByDesc('requested_at')
            ->get();

        $buttonState = $this->buildButtonState($class, $distribution, $student, $submissions->count(), $studentDeadline);

        return compact(
            'class',
            'distribution',
            'submissions',
            'studentDeadline',
            'canRequestExtension',
            'canRevealAnswers',
            'extensions',
            'buttonState'
        );
    }

    /**
     * Bắt đầu hoặc tiếp tục lượt làm bài hợp lệ; tính đồng hồ đếm ngược = min(thời gian làm, hạn - bây giờ).
     */
    public function startExam(CourseClass $class, AssignmentDistribution $distribution, User $student): array
    {
        $distribution->loadMissing([
            'lessonSession',
            'assignment.passages.skill',
            'assignment.passages.questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'assignment.passages.questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
            'assignment.questions.passage',
            'assignment.questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'assignment.questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
        ]);
        $this->assertDistributionInClass($class, $distribution);

        $this->assertStudentCanAttend($class, $student);

        $deadline = $this->deadlines->forStudent($distribution, $student->id);
        $now = now();
        if (($distribution->open_time && $now->lt($distribution->open_time)) || ($deadline && $now->gt($deadline))) {
            throw new DomainException('Bài chưa mở hoặc đã hết hạn.');
        }

        // Dọn dẹp lượt "Đang làm" bị treo nếu đã hết giờ trước khi kiểm tra số lượt
        $inProgress = Submission::where('assignment_distribution_id', $distribution->id)
            ->where('user_id', $student->id)
            ->whereNull('submission_time')
            ->where('status', 'Đang làm')
            ->latest('id')
            ->first();

        if ($inProgress) {
            $remaining = $this->remainingSecondsFor($distribution, $inProgress, $deadline);
            if ($remaining !== null && $remaining <= 0) {
                $this->finalizeSubmission($distribution, $inProgress, [], [], self::SUBMIT_TIMEOUT);
                $inProgress = null;
            }
        }

        $submittedCount = Submission::where('assignment_distribution_id', $distribution->id)
            ->where('user_id', $student->id)
            ->whereNotNull('submission_time')
            ->count();

        if (! $inProgress && $distribution->max_attempts && $submittedCount >= $distribution->max_attempts) {
            throw new DomainException('Bạn đã hết lượt làm bài.');
        }

        if (! $inProgress) {
            $inProgress = Submission::create([
                'assignment_distribution_id' => $distribution->id,
                'user_id' => $student->id,
                'submission_time' => null,
                'submit_method' => null,
                'attempt_number' => $submittedCount + 1,
                'status' => 'Đang làm',
            ]);
        }

        $remainingSeconds = $this->remainingSecondsFor($distribution, $inProgress, $deadline);
        $passages = $this->buildPassagesForTake($distribution);

        return [
            'class' => $class,
            'distribution' => $distribution,
            'submission' => $inProgress,
            'studentDeadline' => $deadline,
            'remainingSeconds' => $remainingSeconds,
            'passages' => $passages,
        ];
    }

    /**
     * Lưu bài làm, ghi nhận thời gian nộp & hình thức nộp, chấm tự động Listening/Reading theo điểm câu hỏi.
     *
     * @param array<string, mixed> $payload
     * @param array<int, UploadedFile> $speakingFiles
     */
    public function submitExam(
        CourseClass $class,
        AssignmentDistribution $distribution,
        User $student,
        array $payload,
        array $speakingFiles = []
    ): Submission {
        $distribution->loadMissing([
            'lessonSession',
            'assignment.passages.questions.options',
            'assignment.passages.questions.keywords',
            'assignment.questions.passage',
            'assignment.questions.options',
            'assignment.questions.keywords',
        ]);
        $this->assertDistributionInClass($class, $distribution);
        $this->assertStudentCanAttend($class, $student);

        $method = in_array($payload['submit_method'] ?? '', self::ALLOWED_SUBMIT_METHODS, true)
            ? (string) $payload['submit_method']
            : self::SUBMIT_MANUAL;

        return DB::transaction(function () use ($distribution, $student, $payload, $speakingFiles, $method) {
            $submissionId = isset($payload['submission_id']) ? (int) $payload['submission_id'] : null;

            $submission = null;
            if ($submissionId) {
                $submission = Submission::where('id', $submissionId)
                    ->where('assignment_distribution_id', $distribution->id)
                    ->where('user_id', $student->id)
                    ->lockForUpdate()
                    ->first();

                // Nếu lượt này đã được nộp trước đó (VD: sendBeacon + submit trùng), trả về bản ghi đã chốt
                if ($submission && $submission->submission_time !== null) {
                    return $submission;
                }
            }

            if (! $submission) {
                $submission = Submission::where('assignment_distribution_id', $distribution->id)
                    ->where('user_id', $student->id)
                    ->whereNull('submission_time')
                    ->where('status', 'Đang làm')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();
            }

            $deadline = $this->deadlines->forStudent($distribution, $student->id);
            $now = now();

            if (! $submission) {
                if ($distribution->open_time && $now->lt($distribution->open_time)) {
                    throw new DomainException('Bài tập chưa đến thời gian mở.');
                }
                if ($deadline && $now->gt($deadline->copy()->addMinutes(1)) && $method === self::SUBMIT_MANUAL) {
                    throw new DomainException('Đã quá hạn nộp bài.');
                }

                $submittedCount = Submission::where('assignment_distribution_id', $distribution->id)
                    ->where('user_id', $student->id)
                    ->whereNotNull('submission_time')
                    ->count();

                if ($distribution->max_attempts && $submittedCount >= $distribution->max_attempts) {
                    throw new DomainException('Bạn đã hết lượt làm bài.');
                }

                $submission = Submission::create([
                    'assignment_distribution_id' => $distribution->id,
                    'user_id' => $student->id,
                    'submission_time' => null,
                    'attempt_number' => $submittedCount + 1,
                    'status' => 'Đang làm',
                ]);
            }

            return $this->finalizeSubmission($distribution, $submission, $payload, $speakingFiles, $method);
        });
    }

    public function submissionDetailData(
        CourseClass $class,
        AssignmentDistribution $distribution,
        Submission $submission,
        User $student
    ): array {
        $distribution->loadMissing([
            'lessonSession',
            'assignment.passages.skill',
            'assignment.passages.questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'assignment.passages.questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
            'assignment.questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'assignment.questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
        ]);
        $this->assertDistributionInClass($class, $distribution);
        abort_unless(
            (int) $submission->assignment_distribution_id === (int) $distribution->id
                && (int) $submission->user_id === (int) $student->id,
            404
        );

        $passages = $this->buildPassagesForTake($distribution);
        $questions = $this->collectQuestions($distribution);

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

        $skillPresence = [
            'listening' => $questions->contains(fn ($q) => (int) ($q->passage?->skill_id ?? $q->skill_id) === 1),
            'reading' => $questions->contains(fn ($q) => (int) ($q->passage?->skill_id ?? $q->skill_id) === 2),
            'writing' => $questions->contains(fn ($q) => $q->question_type === 'writing' || (int) ($q->passage?->skill_id ?? $q->skill_id) === 3),
            'speaking' => $questions->contains(fn ($q) => $q->question_type === 'speaking' || (int) ($q->passage?->skill_id ?? $q->skill_id) === 4),
        ];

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
            'skillPresence',
            'gradeHistories'
        );
    }

    private function finalizeSubmission(
        AssignmentDistribution $distribution,
        Submission $submission,
        array $payload,
        array $speakingFiles,
        string $method
    ): Submission {
        $questions = $this->collectQuestions($distribution);

        $earnedListeningPoints = 0.0;
        $totalListeningPoints = 0.0;
        $earnedReadingPoints = 0.0;
        $totalReadingPoints = 0.0;

        $mcInputs = is_array($payload['answers'] ?? null) ? $payload['answers'] : [];
        $blankInputs = is_array($payload['answers_blank'] ?? null) ? $payload['answers_blank'] : [];
        $writingInputs = is_array($payload['answers_writing'] ?? null) ? $payload['answers_writing'] : [];

        foreach ($questions as $question) {
            $skillId = (int) ($question->passage?->skill_id ?? $question->skill_id);
            $points = (float) ($question->points > 0 ? $question->points : 1);
            $isListening = $skillId === 1;
            $isReading = $skillId === 2;

            if (in_array($question->question_type, ['trac_nghiem', 'dung_sai'], true)) {
                if ($isListening) {
                    $totalListeningPoints += $points;
                } elseif ($isReading) {
                    $totalReadingPoints += $points;
                }

                $selectedOptionId = $mcInputs[$question->id] ?? null;
                if ($selectedOptionId !== null && $selectedOptionId !== '') {
                    $selectedOptionId = (int) $selectedOptionId;
                    $option = $question->options->firstWhere('id', $selectedOptionId);
                    if ($option) {
                        $isCorrect = (bool) $option->is_correct;
                        if ($isCorrect) {
                            if ($isListening) {
                                $earnedListeningPoints += $points;
                            } elseif ($isReading) {
                                $earnedReadingPoints += $points;
                            }
                        }

                        AnswerMultipleChoice::create([
                            'is_auto_correct' => $isCorrect,
                            'submission_id' => $submission->id,
                            'question_id' => $question->id,
                            'question_option_id' => $selectedOptionId,
                        ]);
                    }
                }
            } elseif ($question->question_type === 'dien_tu') {
                if ($isListening) {
                    $totalListeningPoints += $points;
                } elseif ($isReading) {
                    $totalReadingPoints += $points;
                }

                $inputs = is_array($blankInputs[$question->id] ?? null) ? $blankInputs[$question->id] : [];
                $fillBlank = AnswerFillBlank::create([
                    'submission_id' => $submission->id,
                    'question_id' => $question->id,
                ]);

                $allBlanksCorrect = $question->keywords->isNotEmpty();
                foreach ($question->keywords as $keyword) {
                    $studentText = isset($inputs[$keyword->blank_order]) ? trim((string) $inputs[$keyword->blank_order]) : '';
                    $blankCorrect = strcasecmp($studentText, trim((string) $keyword->correct_keyword)) === 0;
                    if (! $blankCorrect) {
                        $allBlanksCorrect = false;
                    }

                    AnswerFillBlankDetail::create([
                        'blank_order' => $keyword->blank_order,
                        'student_input' => $studentText,
                        'is_correct' => $blankCorrect,
                        'answer_fill_blank_id' => $fillBlank->id,
                    ]);
                }

                if ($allBlanksCorrect) {
                    if ($isListening) {
                        $earnedListeningPoints += $points;
                    } elseif ($isReading) {
                        $earnedReadingPoints += $points;
                    }
                }
            } elseif ($question->question_type === 'writing') {
                $essayContent = (string) ($writingInputs[$question->id] ?? '');
                $trimmed = trim($essayContent);
                $wordCount = $trimmed !== '' ? count(preg_split('/\s+/u', $trimmed) ?: []) : 0;

                AnswerWriting::create([
                    'essay_content' => $essayContent,
                    'word_count' => $wordCount,
                    'submission_id' => $submission->id,
                    'question_id' => $question->id,
                ]);
            } elseif ($question->question_type === 'speaking') {
                $audioPath = '';
                $file = $speakingFiles[$question->id] ?? null;
                if ($file instanceof UploadedFile) {
                    $audioPath = (string) $file->store('submissions/speaking', 'local');
                }

                AnswerSpeaking::create([
                    'audio_file_path' => $audioPath,
                    'duration_seconds' => null,
                    'submission_id' => $submission->id,
                    'question_id' => $question->id,
                ]);
            }
        }

        $listeningBand = IeltsScoreService::calculateSkillBandByPoints($earnedListeningPoints, $totalListeningPoints);
        $readingBand = IeltsScoreService::calculateSkillBandByPoints($earnedReadingPoints, $totalReadingPoints);

        $hasManualQuestions = $questions->contains(
            fn (Question $q) => in_array($q->question_type, ['writing', 'speaking'], true)
        );

        $submission->submission_time = now();
        $submission->submit_method = $method;
        $submission->listening_grade = $listeningBand;
        $submission->reading_grade = $readingBand;

        if ($hasManualQuestions) {
            $submission->status = 'submitted';
            $submission->total_grade = null;
        } else {
            $submission->total_grade = IeltsScoreService::calculateOverall([
                $listeningBand,
                $readingBand,
                $submission->writing_grade,
                $submission->speaking_grade,
            ]);
            $submission->status = 'graded';
        }

        $submission->save();

        // Luồng phụ 3.1 (2.1.13): bài chỉ gồm câu chấm tự động -> Đã chấm & gửi kết quả đến tài khoản + email học viên
        if (! $hasManualQuestions) {
            $submission->loadMissing('user', 'assignmentDistribution.assignment', 'assignmentDistribution.lessonSession');
            if ($submission->user) {
                $title = $submission->assignmentDistribution?->assignment?->title ?? 'Bài tập';
                $scoreText = $submission->total_grade !== null ? number_format((float) $submission->total_grade, 1) : '0.0';
                $this->notifications->send(
                    'Kết quả chấm bài: ' . $title,
                    "Bài {$title} đã được chấm tự động. Điểm Overall: {$scoreText}.",
                    $submission->user,
                    null,
                    'grade_updated',
                    email: true,
                    meta: [
                        'class_id' => $submission->assignmentDistribution?->lessonSession?->course_class_id,
                        'distribution_id' => $submission->assignment_distribution_id,
                        'submission_id' => $submission->id,
                    ]
                );
            }
        }

        return $submission;
    }

    private function collectQuestions(AssignmentDistribution $distribution): Collection
    {
        $passages = $distribution->assignment?->passages ?? collect();
        if ($passages->isNotEmpty()) {
            return $passages->flatMap(fn ($passage) => $passage->questions)->values();
        }

        return $distribution->assignment?->questions ?? collect();
    }

    private function buildPassagesForTake(AssignmentDistribution $distribution): Collection
    {
        $assignment = $distribution->assignment;
        $passages = $assignment?->passages ?? collect();

        if ($passages->isEmpty() && $assignment && $assignment->questions->isNotEmpty()) {
            $fallback = (object) [
                'id' => 0,
                'order_number' => 1,
                'section' => 'Chung',
                'title' => null,
                'content' => null,
                'file_path' => $assignment->file_path,
                'skill_id' => $assignment->questions->first()->skill_id,
                'skill' => $assignment->questions->first()->skill,
                'questions' => $assignment->questions,
            ];
            $passages = collect([$fallback]);
        }

        return $passages->map(function ($passage) {
            $media = $this->resolvePassageMedia(
                $passage->file_path ?? null,
                (int) ($passage->skill_id ?? 0),
                isset($passage->id) && (int) $passage->id > 0 ? (int) $passage->id : null
            );
            $passage->media_type = $media['type'];
            $passage->media_url = $media['url'];

            return $passage;
        })->values();
    }

    /** @return array{type: ?string, url: ?string} */
    private function resolvePassageMedia(?string $filePath, int $skillId, ?int $passageId = null): array
    {
        $path = trim((string) $filePath);
        if ($path === '') {
            return ['type' => null, 'url' => null];
        }

        $isUrl = (bool) filter_var($path, FILTER_VALIDATE_URL);
        if ($isUrl && preg_match('~^https?://drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:[^#]*&)?id=)([a-zA-Z0-9_-]+)~i', $path, $matches)) {
            if ($passageId) {
                return [
                    'type' => 'audio',
                    'url'  => route('files.passage-audio', $passageId),
                ];
            }

            return [
                'type' => 'gdrive',
                'url'  => "https://drive.google.com/file/d/{$matches[1]}/preview",
            ];
        }

        $url = $isUrl ? $path : asset('storage/' . ltrim($path, '/'));
        $ext = strtolower((string) pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));

        if ($skillId === 1 || in_array($ext, ['mp3', 'wav', 'ogg', 'm4a', 'aac'], true)) {
            return ['type' => 'audio', 'url' => $url];
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
            return ['type' => 'image', 'url' => $url];
        }

        return ['type' => 'link', 'url' => $url];
    }

    private function remainingSecondsFor(
        AssignmentDistribution $distribution,
        Submission $submission,
        ?CarbonInterface $deadline
    ): ?int {
        $now = now();
        $untilDeadline = $deadline ? max(0, (int) $now->diffInSeconds($deadline, false)) : null;

        if ($distribution->duration_minutes) {
            $startedAt = $submission->created_at ? Carbon::parse($submission->created_at) : $now;
            $durationEnd = $startedAt->copy()->addMinutes((int) $distribution->duration_minutes);
            $untilDuration = max(0, (int) $now->diffInSeconds($durationEnd, false));

            return $untilDeadline !== null ? min($untilDuration, $untilDeadline) : $untilDuration;
        }

        return $untilDeadline;
    }

    private function buildButtonState(
        CourseClass $class,
        AssignmentDistribution $distribution,
        User $student,
        int $attemptedCount,
        ?CarbonInterface $studentDeadline
    ): array {
        $statusValue = DB::table('class_user')
            ->where('course_class_id', $class->id)
            ->where('user_id', $student->id)
            ->value('status');
        $canAttend = $student->isActive()
            && ClassMemberStatus::tryFrom((string) $statusValue)?->canAttend();

        $now = now();
        $isOpen = $canAttend;
        $disabledMessage = 'Bạn không đủ điều kiện thực hiện làm bài trong lớp học này.';

        if ($canAttend) {
            if ($distribution->open_time && $now->lt($distribution->open_time)) {
                $isOpen = false;
                $disabledMessage = 'Bài tập chưa đến thời gian mở.';
            } elseif ($studentDeadline && $now->gt($studentDeadline)) {
                $isOpen = false;
                $disabledMessage = 'Đã quá hạn nộp bài.';
            } elseif ($distribution->max_attempts && $attemptedCount >= $distribution->max_attempts) {
                $isOpen = false;
                $disabledMessage = 'Bạn đã hết số lần làm bài cho phép.';
            }
        }

        return [
            'status' => $isOpen ? 'enabled' : 'disabled',
            'text' => $isOpen ? ($attemptedCount > 0 ? 'LÀM LẠI BÀI' : 'LÀM BÀI') : 'BÀI TẬP ĐANG KHÓA',
            'disabled_message' => $disabledMessage,
            'link' => route('student.classes.assignments.take', [$class->id, $distribution->id]),
        ];
    }

    private function assertStudentCanAttend(CourseClass $class, User $student): void
    {
        $statusValue = DB::table('class_user')
            ->where('course_class_id', $class->id)
            ->where('user_id', $student->id)
            ->value('status');

        $allowed = $student->isActive()
            && ClassMemberStatus::tryFrom((string) $statusValue)?->canAttend();

        if (! $allowed) {
            throw new DomainException('Bạn không có quyền vào lớp này.');
        }
    }

    private function assertDistributionInClass(CourseClass $class, AssignmentDistribution $distribution): void
    {
        abort_unless((int) $distribution->lessonSession?->course_class_id === (int) $class->id, 404);
    }
}
