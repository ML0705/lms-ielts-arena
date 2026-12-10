<?php

namespace App\Http\Controllers;

use App\Models\AssignmentExtension;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

// [M3 - Người 3] Dựng trong khung và sở hữu. Tải file có kiểm tra quyền.
// Mọi file upload lưu ở đĩa 'local' (storage/app/private), KHÔNG lưu đĩa 'public' để không ai mở trực tiếp qua /storage/...
// M2 (Người 2) thêm hàm leaveEvidence; M4 (Người 4) thêm hàm speakingAudio theo mẫu bên dưới.
class FileController extends Controller
{
    public function material(Material $material)
    {
        Gate::authorize('download', $material); // MaterialPolicy

        return $this->download($material->file_path, $material->title);
    }

    // Minh chứng xin gia hạn (2.1.18): chỉ học viên gửi và giáo viên đã giao bài (xem trực tiếp; ?download=1 để tải về)
    public function extensionEvidence(Request $request, AssignmentExtension $extension)
    {
        $user = Auth::user();
        $extension->loadMissing('distribution');
        abort_unless((int) $user->id === (int) $extension->user_id || (int) $user->id === (int) $extension->distribution?->user_id, 403);

        if ($request->boolean('download')) {
            return $this->download($extension->evidence_path, 'minh-chung-gia-han');
        }

        return $this->inline($extension->evidence_path, 'minh-chung-gia-han');
    }

    // TODO (M2 - Người 2): leaveEvidence(LeaveRequest) - chỉ học viên gửi đơn và Trợ lý của lớp
    // TODO (M4 - Người 4): speakingAudio(AnswerSpeaking) - chỉ học viên nộp và giáo viên của lớp

    private function download(?string $path, string $name)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $this->buildFilename($path, $name));
    }

    private function inline(?string $path, string $name)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $this->buildFilename($path, $name));
    }

    private function buildFilename(string $path, string $name): string
    {
        $safeName = trim((string) preg_replace('/[\/\\\\]+/', '-', $name)) ?: 'tai-lieu';
        $ext = pathinfo($path, PATHINFO_EXTENSION);

        return $ext !== '' ? "{$safeName}.{$ext}" : $safeName;
    }
}
