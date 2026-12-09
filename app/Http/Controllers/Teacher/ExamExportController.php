<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Services\ExamPdfService;
use Throwable;

// [M3 - Người 3] Nút "Tải đề" trong Ngân hàng đề (2.1.10 / 2.1.11): PDF Đề hoặc Đáp án để in thi giữa/cuối khóa.
// Ngân hàng đề dùng chung nên mọi giáo viên đều tải được. Route gắn 'role:teacher'.
class ExamExportController extends Controller
{
    public function __construct(private ExamPdfService $pdf) {}

    public function download(Assignment $assignment, string $part)
    {
        abort_unless(in_array($part, ['de', 'dap-an'], true), 404);

        try {
            [$name, $content] = $this->pdf->render($assignment, $part === 'dap-an');

            if ($content === '') {
                return redirect()->back()->with('error', 'Tải đề không thành công, vui lòng thử lại');
            }

            return response($content, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$name}\"",
            ]);
        } catch (Throwable) {
            return redirect()->back()->with('error', 'Tải đề không thành công, vui lòng thử lại');
        }
    }
}
