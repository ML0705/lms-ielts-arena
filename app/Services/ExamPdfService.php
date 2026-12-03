<?php

namespace App\Services;

use App\Models\Assignment;

/**
 * [M3 - Người 3] Nút "Tải đề" trong Ngân hàng đề (2.1.10): xuất PDF gồm Đề và Đáp án để in thi giữa/cuối khóa.
 * Phần Speaking chỉ in câu hỏi. Tải đề KHÔNG tính là "đã giao" (không khóa Sửa/Xóa).
 * Cài thư viện: composer require barryvdh/laravel-dompdf
 */
class ExamPdfService
{
    /** @return array{0: string, 1: string} [tên file, nội dung PDF] */
    public function render(Assignment $assignment, bool $withAnswers): array
    {
        $assignment->load('passages.skill', 'passages.questions.options', 'passages.questions.keywords');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('teacher.exams.pdf', [
            'assignment' => $assignment,
            'withAnswers' => $withAnswers,   // false: bản Đề; true: bản Đáp án
        ]);

        $name = ($withAnswers ? 'Dap_an_' : 'De_').$assignment->id.'.pdf';

        return [$name, $pdf->output()];
    }
}
