<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Passage;
use App\Models\Question;
use App\Models\Skill;
use Illuminate\Support\Facades\DB;

/**
 * [M3 - Người 3] Quy trình 2.1.10: kiểm tra, chuẩn hóa và lưu bài tập gồm ĐOẠN VĂN và CÂU HỎI.
 * Một đoạn văn (bài đọc / audio / đề chung) có nhiều câu hỏi;
 * câu trắc nghiệm có đủ 4 phương án A-D và đúng 1 đáp án đúng; Đúng/Sai dùng A = Đúng, B = Sai.
 */
class QuestionImportService
{
    public const SECTION_BY_SKILL = [
        'Listening' => ['Part 1', 'Part 2', 'Part 3', 'Part 4', 'Chung'],
        'Reading'   => ['Passage 1', 'Passage 2', 'Passage 3', 'Chung'],
        'Writing'   => ['Task 1', 'Task 2', 'Chung'],
        'Speaking'  => ['Part 1', 'Part 2', 'Part 3', 'Chung'],
    ];

    public const QUESTION_TYPES = [
        'trac_nghiem' => 'Trắc nghiệm',
        'dung_sai'    => 'True/False',
        'dien_tu'     => 'Điền từ',
        'writing'     => 'Viết (Tự luận)',
        'speaking'    => 'Nói (Ghi âm)',
    ];

    /**
     * @return array<string, string[]> lỗi theo khóa "passage.{i}" / "question.{i}" / "general"
     */
    public function validate(array $passages, array $questions): array
    {
        $errors = [];

        if (empty($passages)) {
            $errors['general'][] = 'Bài tập phải có ít nhất 1 đoạn văn.';
        }
        if (empty($questions)) {
            $errors['general'][] = 'Bài tập phải có ít nhất 1 câu hỏi.';
        }

        $skillsById = Skill::pluck('name', 'id')->all();
        $orders = [];
        $codes = [];
        $seenCodes = [];

        foreach ($passages as $i => $p) {
            if (isset($p['order']) && $p['order'] !== '' && $p['order'] !== null) {
                $orders[] = is_numeric($p['order']) ? (int) $p['order'] : $p['order'];
            }

            if (array_key_exists('code', $p)) {
                $code = trim((string) ($p['code'] ?? ''));
                if ($code === '') {
                    $errors["passage.$i"][] = 'Thiếu mã đoạn văn.';
                } else {
                    $codeKey = mb_strtolower($code);
                    if (isset($seenCodes[$codeKey])) {
                        $errors["passage.$i"][] = "Mã đoạn \"{$code}\" bị trùng lặp.";
                    }
                    $seenCodes[$codeKey] = true;
                    $codes[] = $codeKey;
                }
            }

            $skillId = $p['skill_id'] ?? null;
            $skill = is_numeric($skillId) ? ($skillsById[(int) $skillId] ?? null) : null;
            if (! $skill) {
                $errors["passage.$i"][] = 'Kỹ năng không hợp lệ (Listening / Reading / Writing / Speaking).';
            }

            $section = trim((string) ($p['section'] ?? ''));
            if ($section === '') {
                $errors["passage.$i"][] = 'Thiếu phần thi (VD: Part 1, Passage 1, Task 1 hoặc Chung).';
            } elseif ($skill && isset(self::SECTION_BY_SKILL[$skill])) {
                $allowed = array_map('mb_strtolower', self::SECTION_BY_SKILL[$skill]);
                if (! in_array(mb_strtolower($section), $allowed, true)) {
                    $errors["passage.$i"][] = "Phần thi \"{$section}\" không phù hợp với kỹ năng {$skill} (" . implode(', ', self::SECTION_BY_SKILL[$skill]) . ').';
                }
            }

            if ($skill === 'Reading' && trim((string) ($p['content'] ?? '')) === '') {
                $errors["passage.$i"][] = 'Thiếu nội dung bài đọc (bắt buộc với Reading).';
            }

            if ($skill === 'Listening' && trim((string) ($p['file_path'] ?? '')) === '') {
                $errors["passage.$i"][] = 'Thiếu link/file âm thanh (bắt buộc với Listening).';
            }
        }

        foreach ($questions as $i => $q) {
            $hasPassageRef = false;
            if (array_key_exists('passage_code', $q) && $codes !== []) {
                $pCode = mb_strtolower(trim((string) ($q['passage_code'] ?? '')));
                $hasPassageRef = ($pCode !== '' && in_array($pCode, $codes, true));
            } elseif (isset($q['passage_order'])) {
                $pOrder = is_numeric($q['passage_order']) ? (int) $q['passage_order'] : $q['passage_order'];
                $hasPassageRef = in_array($pOrder, $orders, true);
            }

            if (! $hasPassageRef) {
                $refCode = trim((string) ($q['passage_code'] ?? ''));
                $errors["question.$i"][] = $refCode !== ''
                    ? "Mã đoạn \"{$refCode}\" không khớp với đoạn văn nào (kiểm tra lại mã đoạn của câu hỏi hoặc của đoạn văn)."
                    : 'Câu hỏi không tham chiếu tới mã đoạn văn hợp lệ nào.';
            }

            if (trim((string) ($q['text'] ?? '')) === '') {
                $errors["question.$i"][] = 'Thiếu nội dung câu hỏi.';
            }

            if (! is_numeric($q['points'] ?? null) || (float) $q['points'] <= 0) {
                $errors["question.$i"][] = 'Điểm số phải là số dương (> 0).';
            }

            switch ($q['type'] ?? null) {
                case 'trac_nghiem':
                    $rawOptions = $q['options'] ?? [];
                    $missingLetters = [];
                    foreach (['A', 'B', 'C', 'D'] as $letter) {
                        if (trim((string) ($rawOptions[$letter] ?? '')) === '') {
                            $missingLetters[] = $letter;
                        }
                    }
                    if ($missingLetters !== []) {
                        $errors["question.$i"][] = 'Phải có đủ 4 phương án A, B, C, D (đang thiếu: ' . implode(', ', $missingLetters) . ').';
                    }
                    if (! in_array($q['correct'] ?? null, ['A', 'B', 'C', 'D'], true)) {
                        $errors["question.$i"][] = 'Phải có đúng 1 đáp án đúng (A/B/C/D).';
                    }
                    break;

                case 'dung_sai':
                    if (! in_array($q['correct'] ?? null, ['True', 'False', 'Đúng', 'Sai'], true)) {
                        $errors["question.$i"][] = 'Đáp án True/False phải là "True" hoặc "False".';
                    }
                    break;

                case 'dien_tu':
                    if (! empty($q['keywords_error'])) {
                        $errors["question.$i"][] = (string) $q['keywords_error'];
                        break;
                    }
                    $keywords = $q['keywords'] ?? [];
                    if (! is_array($keywords) || $keywords === []) {
                        $errors["question.$i"][] = 'Thiếu từ khóa đáp án cho ô trống.';
                        break;
                    }
                    foreach ($keywords as $blank => $word) {
                        if (! is_numeric($blank) || (int) $blank <= 0) {
                            $errors["question.$i"][] = 'STT ô trống phải là số nguyên dương (1, 2, 3...).';
                            break;
                        }
                        if (trim((string) $word) === '') {
                            $errors["question.$i"][] = "Thiếu từ khóa đáp án cho ô trống số {$blank}.";
                            break;
                        }
                    }
                    break;

                case 'speaking':
                    if (! is_numeric($q['max_recording_time'] ?? null) || (int) $q['max_recording_time'] <= 0) {
                        $errors["question.$i"][] = 'Thiếu giới hạn thời gian ghi âm (số giây > 0).';
                    }
                    break;

                case 'writing':
                    break;

                default:
                    $errors["question.$i"][] = 'Dạng câu hỏi không hợp lệ.';
            }
        }

        return $errors;
    }

    public function save(Assignment $assignment, array $passages, array $questions): void
    {
        DB::transaction(function () use ($assignment, $passages, $questions) {
            $mapByOrder = [];
            $mapByCode = [];

            foreach (array_values($passages) as $idx => $p) {
                $orderNumber = (isset($p['order']) && is_numeric($p['order']) && (int) $p['order'] > 0)
                    ? (int) $p['order']
                    : ($idx + 1);

                $passage = Passage::create([
                    'order_number'  => $orderNumber,
                    'section'       => trim((string) ($p['section'] ?? 'Chung')) ?: 'Chung',
                    'title'         => isset($p['title']) && trim((string) $p['title']) !== '' ? trim((string) $p['title']) : null,
                    'content'       => isset($p['content']) && trim((string) $p['content']) !== '' ? (string) $p['content'] : null,
                    'file_path'     => isset($p['file_path']) && trim((string) $p['file_path']) !== '' ? trim((string) $p['file_path']) : null,
                    'assignment_id' => $assignment->id,
                    'skill_id'      => (int) $p['skill_id'],
                ]);

                $mapByOrder[$orderNumber] = $passage;
                if (isset($p['code']) && trim((string) $p['code']) !== '') {
                    $mapByCode[mb_strtolower(trim((string) $p['code']))] = $passage;
                }
            }

            $next = 1;
            foreach ($questions as $q) {
                $passage = null;
                if (isset($q['passage_code']) && trim((string) $q['passage_code']) !== '') {
                    $passage = $mapByCode[mb_strtolower(trim((string) $q['passage_code']))] ?? null;
                }
                if (! $passage && isset($q['passage_order'])) {
                    $passage = $mapByOrder[(int) $q['passage_order']] ?? null;
                }
                if (! $passage) {
                    throw new \InvalidArgumentException('Câu hỏi tham chiếu tới đoạn văn không tồn tại.');
                }

                $explicitNumber = (isset($q['number']) && is_numeric($q['number']) && (int) $q['number'] > 0)
                    ? (int) $q['number']
                    : $next;

                $question = Question::create([
                    'passage_id'         => $passage->id,
                    'assignment_id'      => $assignment->id,
                    'skill_id'           => $passage->skill_id,
                    'question_number'    => $explicitNumber,
                    'question_type'      => $q['type'],
                    'question_text'      => trim((string) ($q['text'] ?? '')),
                    'points'             => (float) $q['points'],
                    'max_recording_time' => $q['type'] === 'speaking' && isset($q['max_recording_time'])
                        ? (int) $q['max_recording_time']
                        : null,
                ]);
                $next = max($next, $question->question_number) + 1;

                if ($q['type'] === 'trac_nghiem') {
                    foreach (['A', 'B', 'C', 'D'] as $letter) {
                        $content = trim((string) ($q['options'][$letter] ?? ''));
                        $question->options()->create([
                            'option_letter'  => $letter,
                            'option_content' => $content,
                            'is_correct'     => $letter === $q['correct'],
                        ]);
                    }
                } elseif ($q['type'] === 'dung_sai') {
                    $isTrue = in_array($q['correct'] ?? null, ['True', 'Đúng'], true);
                    $question->options()->createMany([
                        ['option_letter' => 'A', 'option_content' => 'True', 'is_correct' => $isTrue],
                        ['option_letter' => 'B', 'option_content' => 'False', 'is_correct' => ! $isTrue],
                    ]);
                } elseif ($q['type'] === 'dien_tu') {
                    foreach ($q['keywords'] as $blank => $word) {
                        $question->keywords()->create([
                            'blank_order'     => (int) $blank,
                            'correct_keyword' => trim((string) $word),
                        ]);
                    }
                }
            }
        });
    }

    public function replace(Assignment $assignment, array $passages, array $questions): void
    {
        DB::transaction(function () use ($assignment, $passages, $questions) {
            foreach ($assignment->questions()->get() as $oldQuestion) {
                $oldQuestion->options()->delete();
                $oldQuestion->keywords()->delete();
                $oldQuestion->delete();
            }
            $assignment->passages()->delete();

            $this->save($assignment, $passages, $questions);
        });
    }

    /**
     * Chuyển dữ liệu từ form (Preview hoặc Edit) về cấu trúc chuẩn [$passages, $questions] để validate và lưu.
     *
     * @return array{passages: array<int, array<string, mixed>>, questions: array<int, array<string, mixed>>}
     */
    public function normalizeFormInput(array $rawPassages, array $rawQuestions): array
    {
        $passages = [];
        $codeToOrder = [];

        foreach (array_values($rawPassages) as $idx => $p) {
            $order = $idx + 1;
            // Ô mã đoạn bị xóa trống (gửi lên là null/'') phải giữ trống để báo lỗi "Thiếu mã đoạn văn",
            // chỉ tự sinh "P{n}" khi dữ liệu hoàn toàn không có trường mã đoạn.
            $code = array_key_exists('code', $p) ? trim((string) $p['code']) : 'P' . $order;
            if ($code !== '') {
                $codeToOrder[mb_strtolower($code)] = $order;
            }

            $passages[] = [
                'order'     => $order,
                'code'      => $code,
                'skill_id'  => isset($p['skill_id']) && is_numeric($p['skill_id']) ? (int) $p['skill_id'] : null,
                'section'   => trim((string) ($p['section'] ?? '')),
                'title'     => trim((string) ($p['title'] ?? '')),
                'content'   => (string) ($p['content'] ?? ''),
                'file_path' => trim((string) ($p['file_path'] ?? '')),
            ];
        }

        $questions = [];
        foreach (array_values($rawQuestions) as $q) {
            $type = trim((string) ($q['type'] ?? ''));
            $passageCode = trim((string) ($q['passage_code'] ?? ''));
            $passageOrder = $codeToOrder[mb_strtolower($passageCode)] ?? null;

            $options = [];
            foreach (['A', 'B', 'C', 'D'] as $letter) {
                $options[$letter] = trim((string) ($q['options'][$letter] ?? ''));
            }

            $keywords = [];
            $keywordsError = null;
            if ($type === 'dien_tu') {
                $rawKeywords = $q['keywords'] ?? [];
                if (is_array($rawKeywords)) {
                    foreach ($rawKeywords as $kRow) {
                        if (is_array($kRow)) {
                            $blankOrder = trim((string) ($kRow['blank_order'] ?? ''));
                            $word = trim((string) ($kRow['correct_keyword'] ?? ''));
                            if ($blankOrder === '' && $word === '') {
                                continue;
                            }
                            if (! is_numeric($blankOrder) || (int) $blankOrder <= 0) {
                                $keywordsError = 'STT ô trống phải là số nguyên dương (1, 2, 3...).';
                                break;
                            }
                            $keywords[(int) $blankOrder] = $word;
                        }
                    }
                }
            }

            $correct = null;
            if ($type === 'trac_nghiem') {
                $correct = strtoupper(trim((string) ($q['correct_mc'] ?? ($q['correct'] ?? ''))));
            } elseif ($type === 'dung_sai') {
                $rawTf = trim((string) ($q['correct_tf'] ?? ($q['correct'] ?? '')));
                $correct = match (mb_strtolower($rawTf)) {
                    'true', 'đúng', 'dung', 'a' => 'True',
                    'false', 'sai', 'b' => 'False',
                    default => $rawTf,
                };
            }

            $numberRaw = trim((string) ($q['number'] ?? ''));

            $questions[] = [
                'number'             => $numberRaw !== '' && is_numeric($numberRaw) ? (int) $numberRaw : null,
                'passage_code'       => $passageCode,
                'passage_order'      => $passageOrder,
                'type'               => $type,
                'text'               => trim((string) ($q['text'] ?? '')),
                'file_path'          => trim((string) ($q['file_path'] ?? '')),
                'options'            => $options,
                'correct'            => $correct,
                'keywords'           => $keywords,
                'keywords_error'     => $keywordsError,
                'max_recording_time' => isset($q['max_recording_time']) && trim((string) $q['max_recording_time']) !== ''
                    ? (is_numeric($q['max_recording_time']) ? (int) $q['max_recording_time'] : $q['max_recording_time'])
                    : null,
                'points'             => isset($q['points']) && is_numeric($q['points']) ? (float) $q['points'] : $q['points'] ?? null,
            ];
        }

        return [
            'passages'  => $passages,
            'questions' => $questions,
        ];
    }

    /**
     * Xuất dữ liệu từ Assignment hiện có sang cấu trúc dùng cho Form Edit.
     *
     * @return array{passages: array<int, array<string, mixed>>, questions: array<int, array<string, mixed>>}
     */
    public function exportForForm(Assignment $assignment): array
    {
        $assignment->loadMissing(['passages.skill', 'passages.questions.options', 'passages.questions.keywords', 'questions.options', 'questions.keywords']);

        $passages = [];
        $questions = [];
        $passageCodeMap = [];

        foreach ($assignment->passages as $idx => $passage) {
            $order = $idx + 1;
            $code = 'P' . $order;
            $passageCodeMap[$passage->id] = $code;

            $passages[] = [
                'order'     => $order,
                'code'      => $code,
                'skill_id'  => $passage->skill_id,
                'section'   => $passage->section,
                'title'     => $passage->title ?? '',
                'content'   => $passage->content ?? '',
                'file_path' => $passage->file_path ?? '',
            ];

            foreach ($passage->questions as $question) {
                $questions[] = $this->mapQuestionToFormArray($question, $code, $order);
            }
        }

        // Phòng vệ nếu có câu hỏi cũ chưa có passage_id
        if ($passages === [] && $assignment->questions->isNotEmpty()) {
            $firstSkillId = $assignment->questions->first()->skill_id;
            $passages[] = [
                'order'     => 1,
                'code'      => 'P1',
                'skill_id'  => $firstSkillId,
                'section'   => 'Chung',
                'title'     => '',
                'content'   => '',
                'file_path' => $assignment->file_path ?? '',
            ];
            foreach ($assignment->questions as $question) {
                $questions[] = $this->mapQuestionToFormArray($question, 'P1', 1);
            }
        }

        return [
            'passages'  => $passages,
            'questions' => $questions,
        ];
    }

    private function mapQuestionToFormArray(Question $question, string $passageCode, int $passageOrder): array
    {
        $options = ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
        $correct = null;

        if ($question->question_type === 'trac_nghiem') {
            foreach ($question->options as $opt) {
                $letter = strtoupper((string) $opt->option_letter);
                if (array_key_exists($letter, $options)) {
                    $options[$letter] = (string) $opt->option_content;
                }
                if ($opt->is_correct) {
                    $correct = $letter;
                }
            }
        } elseif ($question->question_type === 'dung_sai') {
            $correctOpt = $question->options->firstWhere('is_correct', true);
            if ($correctOpt) {
                $correct = ($correctOpt->option_letter === 'A' || in_array(mb_strtolower($correctOpt->option_content), ['đúng', 'true'], true))
                    ? 'True'
                    : 'False';
            }
        }

        $keywords = [];
        if ($question->question_type === 'dien_tu') {
            foreach ($question->keywords as $kw) {
                $keywords[(int) $kw->blank_order] = (string) $kw->correct_keyword;
            }
        }

        return [
            'number'             => $question->question_number,
            'passage_code'       => $passageCode,
            'passage_order'      => $passageOrder,
            'type'               => $question->question_type,
            'text'               => (string) ($question->question_text ?? ''),
            'file_path'          => '',
            'options'            => $options,
            'correct'            => $correct,
            'keywords'           => $keywords,
            'max_recording_time' => $question->max_recording_time,
            'points'             => (float) $question->points,
        ];
    }
}
