<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Services\ExamPdfService;

// [M3 - Người 3] Nút "Tải đề" trong Ngân hàng đề (2.1.10): PDF Đề hoặc Đáp án để in thi giữa/cuối khóa.
// Ngân hàng đề dùng chung nên mọi giáo viên đều tải được. Route gắn 'role:teacher'.
class ExamExportController extends Controller
{
    public function __construct(private ExamPdfService $pdf) {}

    public function download(Assignment $assignment, string $part)
    {
        abort_unless(in_array($part, ['de', 'dap-an'], true), 404);
        [$name, $content] = $this->pdf->render($assignment, $part === 'dap-an');

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$name}\"",
        ]);
    }
}
