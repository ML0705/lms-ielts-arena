<?php

namespace App\Services;

use App\Models\Assignment;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * [M3 - Người 3] Nút "Tải đề" trong Ngân hàng đề (2.1.10): xuất PDF gồm Đề và Đáp án để in thi giữa/cuối khóa.
 * Phần Speaking chỉ in câu hỏi. Tải đề KHÔNG tính là "đã giao" (không khóa Sửa/Xóa).
 */
class ExamPdfService
{
    /** @return array{0: string, 1: string} [tên file, nội dung PDF] */
    public function render(Assignment $assignment, bool $withAnswers): array
    {
        $assignment->load([
            'passages.skill',
            'passages.questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'passages.questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
            'questions.skill',
            'questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
        ]);

        $pdf = Pdf::loadView('teacher.exams.pdf', [
            'assignment'  => $assignment,
            'withAnswers' => $withAnswers,
        ]);

        $name = ($withAnswers ? 'Dap_an_' : 'De_') . $assignment->id . '.pdf';

        return [$name, $pdf->output()];
    }
}
