<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Passage;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

/**
 * [M3 - Người 3] Quy trình 2.1.10: tạo đề từ file Excel gồm ĐOẠN VĂN và CÂU HỎI.
 * Một đoạn văn (bài đọc / audio / đề chung) có nhiều câu hỏi; câu trắc nghiệm có đủ 4 phương án A-D và đúng 1 đáp án đúng.
 *
 * Luồng: Controller đọc file Excel (ExcelImportService / PhpSpreadsheet) thành 2 mảng $passages, $questions
 *        -> validate() trả lỗi theo từng dòng để hiển thị màn hình xem trước -> save() khi giáo viên xác nhận.
 * Cấu trúc 1 dòng:
 *   $passages[]  = ['order' => 1, 'skill_id' => 2, 'section' => 'Passage 1', 'title' => ..., 'content' => ..., 'file_path' => ...]
 *   $questions[] = ['passage_order' => 1, 'number' => null, 'type' => 'trac_nghiem|dung_sai|dien_tu|writing|speaking',
 *                   'text' => ..., 'points' => 1, 'options' => ['A' => .., 'B' => .., 'C' => .., 'D' => ..],
 *                   'correct' => 'B', 'keywords' => [1 => 'word'], 'max_recording_time' => 120]
 */
class QuestionImportService
{
    /** @return array<string, string[]> lỗi theo khóa "passage.{i}" / "question.{i}" */
    public function validate(array $passages, array $questions): array
    {
        $errors = [];
        $orders = array_column($passages, 'order');
        $skillName = fn ($id) => DB::table('skills')->where('id', $id)->value('name');

        foreach ($passages as $i => $p) {
            $skill = $skillName($p['skill_id'] ?? null);
            if ($skill === 'Reading' && empty($p['content'])) {
                $errors["passage.$i"][] = 'Thiếu bài đọc';
            }
            if ($skill === 'Listening' && empty($p['file_path'])) {
                $errors["passage.$i"][] = 'Thiếu file audio';
            }
        }

        foreach ($questions as $i => $q) {
            if (! in_array($q['passage_order'] ?? null, $orders, true)) {
                $errors["question.$i"][] = 'Câu hỏi không thuộc đoạn văn nào';
            }
            if (($q['points'] ?? 0) <= 0) {
                $errors["question.$i"][] = 'Điểm phải lớn hơn 0';
            }
            switch ($q['type'] ?? null) {
                case 'trac_nghiem':
                    $options = array_filter($q['options'] ?? [], fn ($v) => $v !== null && $v !== '');
                    if (array_keys($options) !== ['A', 'B', 'C', 'D']) {
                        $errors["question.$i"][] = 'Phải có đủ 4 phương án A, B, C, D';
                    }
                    if (! in_array($q['correct'] ?? null, ['A', 'B', 'C', 'D'], true)) {
                        $errors["question.$i"][] = 'Phải có đúng 1 đáp án đúng (A/B/C/D)';
                    }
                    break;
                case 'dung_sai':
                    if (! in_array($q['correct'] ?? null, ['Đúng', 'Sai'], true)) {
                        $errors["question.$i"][] = 'Đáp án phải là Đúng hoặc Sai';
                    }
                    break;
                case 'dien_tu':
                    if (empty($q['keywords'])) {
                        $errors["question.$i"][] = 'Thiếu từ khóa đáp án cho ô trống';
                    }
                    break;
                case 'speaking':
                    if (empty($q['max_recording_time'])) {
                        $errors["question.$i"][] = 'Thiếu giới hạn thời gian ghi âm';
                    }
                    break;
                case 'writing':
                    break;
                default:
                    $errors["question.$i"][] = 'Dạng câu hỏi không hợp lệ';
            }
        }

        return $errors;
    }

    public function save(Assignment $assignment, array $passages, array $questions): void
    {
        DB::transaction(function () use ($assignment, $passages, $questions) {
            $map = [];
            foreach ($passages as $p) {
                $map[$p['order']] = Passage::create([
                    'order_number' => $p['order'], 'section' => $p['section'] ?? 'Chung',
                    'title' => $p['title'] ?? null, 'content' => $p['content'] ?? null,
                    'file_path' => $p['file_path'] ?? null,
                    'assignment_id' => $assignment->id, 'skill_id' => $p['skill_id'],
                ]);
            }

            $next = 1;
            foreach ($questions as $q) {
                $passage = $map[$q['passage_order']];
                $question = Question::create([
                    'passage_id' => $passage->id,
                    'assignment_id' => $assignment->id,     // giữ cột cũ cho tới khi code chuyển hẳn sang passage_id
                    'skill_id' => $passage->skill_id,
                    'question_number' => $q['number'] ?? $next,
                    'question_type' => $q['type'],
                    'question_text' => $q['text'] ?? null,
                    'points' => $q['points'],
                    'max_recording_time' => $q['max_recording_time'] ?? null,
                ]);
                $next = max($next, $question->question_number) + 1;

                if ($q['type'] === 'trac_nghiem') {
                    foreach ($q['options'] as $letter => $content) {
                        $question->options()->create([
                            'option_letter' => $letter, 'option_content' => $content,
                            'is_correct' => $letter === $q['correct'],
                        ]);
                    }
                } elseif ($q['type'] === 'dung_sai') {   // A = Đúng, B = Sai
                    $question->options()->createMany([
                        ['option_letter' => 'A', 'option_content' => 'Đúng', 'is_correct' => $q['correct'] === 'Đúng'],
                        ['option_letter' => 'B', 'option_content' => 'Sai', 'is_correct' => $q['correct'] === 'Sai'],
                    ]);
                } elseif ($q['type'] === 'dien_tu') {
                    foreach ($q['keywords'] as $blank => $word) {
                        $question->keywords()->create(['blank_order' => $blank, 'correct_keyword' => $word]);
                    }
                }
            }
        });
    }
}
