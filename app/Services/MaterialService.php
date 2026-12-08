<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\Material;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * [M3 - Người 3] Nghiệp vụ quy trình 2.1.9: Quản lý tài liệu lớp học.
 * File lưu trên đĩa 'local' (storage/app/private), không lưu public.
 */
class MaterialService
{
    public function findClassOrFail(int $classId): CourseClass
    {
        return CourseClass::findOrFail($classId);
    }

    /**
     * Lấy danh sách tài liệu có lọc/phân trang và thống kê theo định dạng của một lớp.
     *
     * @return array{materials: LengthAwarePaginator, stats: array<string, int>}
     */
    public function getClassMaterialsAndStats(
        CourseClass $class,
        ?string $search = null,
        ?string $filterType = null,
        int $perPage = 10
    ): array {
        $allMaterials = $class->materials()->get(['id', 'file_path']);

        $stats = [
            'total'   => $allMaterials->count(),
            'pdf'     => 0,
            'word'    => 0,
            'excel'   => 0,
            'ppt'     => 0,
            'archive' => 0,
        ];

        foreach ($allMaterials as $item) {
            $ext = strtolower(pathinfo((string) $item->file_path, PATHINFO_EXTENSION));
            if ($ext === 'pdf') {
                $stats['pdf']++;
            } elseif (in_array($ext, ['doc', 'docx'], true)) {
                $stats['word']++;
            } elseif (in_array($ext, ['xls', 'xlsx'], true)) {
                $stats['excel']++;
            } elseif (in_array($ext, ['ppt', 'pptx'], true)) {
                $stats['ppt']++;
            } elseif (in_array($ext, ['zip', 'rar'], true)) {
                $stats['archive']++;
            }
        }

        $query = $class->materials()->with('user');

        $search = trim((string) $search);
        if ($search !== '') {
            $query->where('title', 'like', '%' . $search . '%');
        }

        $filterType = trim((string) $filterType);
        if ($filterType !== '') {
            $extensions = match ($filterType) {
                'pdf'               => ['pdf'],
                'word'              => ['doc', 'docx'],
                'excel'             => ['xls', 'xlsx'],
                'ppt', 'powerpoint' => ['ppt', 'pptx'],
                'archive'           => ['zip', 'rar'],
                default             => [$filterType],
            };

            $query->where(function ($q) use ($extensions) {
                foreach ($extensions as $ext) {
                    $q->orWhere('file_path', 'like', '%.' . $ext);
                }
            });
        }

        $materials = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $materials->getCollection()->transform(function (Material $material) {
            $material->setAttribute('file_size_label', $this->formatFileSize($material->file_path));

            return $material;
        });

        return [
            'materials' => $materials,
            'stats'     => $stats,
        ];
    }

    public function storeMaterial(CourseClass $class, User $teacher, string $title, UploadedFile $file): Material
    {
        return $this->storeMaterials($class, $teacher, [$file], [$title])->first();
    }

    /**
     * Lưu một hoặc nhiều tài liệu lên đĩa 'local' và tạo bản ghi CSDL trong một transaction.
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string|null>   $titles
     * @return Collection<int, Material>
     */
    public function storeMaterials(CourseClass $class, User $teacher, array $files, array $titles = []): Collection
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($class, $teacher, $files, $titles, &$storedPaths) {
                $created = collect();

                foreach (array_values($files) as $index => $file) {
                    $rawTitle = trim((string) ($titles[$index] ?? ''));
                    $title = $rawTitle !== ''
                        ? $rawTitle
                        : (string) pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

                    $filePath = $file->store('uploads/materials', 'local');
                    $storedPaths[] = $filePath;

                    $created->push(Material::create([
                        'title'           => $title,
                        'file_path'       => $filePath,
                        'course_class_id' => $class->id,
                        'user_id'         => $teacher->id,
                        'file_type'       => strtolower($file->getClientOriginalExtension()),
                    ]));
                }

                return $created;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                if ($path && Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->delete($path);
                }
            }

            throw $e;
        }
    }

    public function deleteMaterial(Material $material): void
    {
        if ($material->file_path && Storage::disk('local')->exists($material->file_path)) {
            Storage::disk('local')->delete($material->file_path);
        }

        $material->delete();
    }

    /**
     * @return array<int, string>
     */
    public function allowedExtensions(): array
    {
        $raw = (string) config('lms.upload.material_mimes', 'pdf,doc,docx,xls,xlsx,ppt,pptx');

        return array_values(array_filter(array_map(
            fn (string $ext) => strtolower(trim($ext)),
            explode(',', $raw)
        )));
    }

    public function maxSizeKb(): int
    {
        return (int) config('lms.upload.material_max_kb', 20480);
    }

    public function formatFileSize(?string $path): string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return '--';
        }

        $bytes = Storage::disk('local')->size($path);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        return number_format(max($bytes / 1024, 0.01), 2) . ' KB';
    }
}
