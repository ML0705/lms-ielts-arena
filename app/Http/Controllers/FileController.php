<?php

namespace App\Http\Controllers;

use App\Enums\ClassMemberStatus;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\Material;
use App\Models\Passage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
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

    /**
     * Phát audio đoạn văn (hỗ trợ link Google Drive thông qua cache/stream nội bộ để dùng player gọn đẹp và tua được).
     */
    public function passageAudio(Passage $passage)
    {
        $user = Auth::user();
        if ($user->isStudent()) {
            $canAccess = AssignmentDistribution::query()
                ->where('assignment_id', $passage->assignment_id)
                ->whereHas('lessonSession.courseClass.users', function ($q) use ($user) {
                    $q->where('users.id', $user->id)
                        ->whereIn('class_user.status', [
                            ClassMemberStatus::DangHoc->value,
                            ClassMemberStatus::TiepTucHoc->value,
                            ClassMemberStatus::HoanThanh->value,
                            ClassMemberStatus::KhongHoanThanh->value,
                        ]);
                })
                ->exists();

            abort_unless($canAccess, 403);
        }

        $path = trim((string) $passage->file_path);
        abort_if($path === '', 404);

        if (preg_match('~^https?://drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:[^#]*&)?id=)([a-zA-Z0-9_-]+)~i', $path, $matches)) {
            return $this->streamGoogleDriveAudio($matches[1]);
        }

        if (Storage::disk('local')->exists($path)) {
            return response()->file(Storage::disk('local')->path($path));
        }

        abort(404);
    }

    private function streamGoogleDriveAudio(string $driveId)
    {
        $cachePath = "audio-cache/{$driveId}.audio";
        $metaPath = "audio-cache/{$driveId}.mime";

        if (! Storage::disk('local')->exists($cachePath) || Storage::disk('local')->size($cachePath) === 0) {
            $response = Http::timeout(30)
                ->withOptions(['allow_redirects' => true])
                ->get("https://drive.google.com/uc?export=download&id={$driveId}");

            $contentType = strtolower((string) $response->header('Content-Type'));
            if (! $response->ok() || str_contains($contentType, 'text/html')) {
                $response = Http::timeout(30)
                    ->withOptions(['allow_redirects' => true])
                    ->get("https://drive.usercontent.google.com/download?id={$driveId}&export=download&confirm=t");
                $contentType = strtolower((string) $response->header('Content-Type'));
            }

            abort_if(! $response->ok() || str_contains($contentType, 'text/html') || $response->body() === '', 404);

            $mime = str_starts_with($contentType, 'audio/') ? explode(';', $contentType)[0] : 'audio/mpeg';
            Storage::disk('local')->put($cachePath, $response->body());
            Storage::disk('local')->put($metaPath, $mime);
        }

        $mime = Storage::disk('local')->exists($metaPath)
            ? trim((string) Storage::disk('local')->get($metaPath))
            : 'audio/mpeg';

        return response()->file(Storage::disk('local')->path($cachePath), [
            'Content-Type' => $mime !== '' ? $mime : 'audio/mpeg',
        ]);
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
