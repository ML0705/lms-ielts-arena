<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreMaterialRequest;
use App\Models\CourseClass;
use App\Models\Material;
use App\Services\MaterialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * [M3 - Người 3] Quy trình 2.1.9 phía giáo viên: xem danh sách, upload, xóa tài liệu lớp học.
 * Tải file qua FileController::material (MaterialPolicy).
 */
class MaterialController extends Controller
{
    public function __construct(private MaterialService $materialService) {}

    public function index(Request $request, CourseClass $class)
    {
        $search = (string) $request->query('search', '');
        $filterType = (string) $request->query('type', '');

        $data = $this->materialService->getClassMaterialsAndStats($class, $search, $filterType);
        $allowedExtensions = $this->materialService->allowedExtensions();
        $maxSizeMb = (int) ceil($this->materialService->maxSizeKb() / 1024);

        return view('teacher.materials.index', [
            'class'             => $class,
            'materials'         => $data['materials'],
            'stats'             => $data['stats'],
            'search'            => $search,
            'filterType'        => $filterType,
            'allowedExtensions' => $allowedExtensions,
            'maxSizeMb'         => $maxSizeMb,
        ]);
    }

    public function store(StoreMaterialRequest $request)
    {
        $class = $this->materialService->findClassOrFail((int) $request->validated('class_id'));
        Gate::authorize('createForClass', [Material::class, $class]);

        $uploadedFiles = $request->file('files', []);
        $titles = (array) $request->input('titles', []);

        if (empty($uploadedFiles) && $request->hasFile('file')) {
            $uploadedFiles = [$request->file('file')];
            $titles = [$request->input('title')];
        }

        $created = $this->materialService->storeMaterials(
            $class,
            Auth::user(),
            $uploadedFiles,
            $titles
        );

        $message = $created->count() > 1
            ? "Upload tài liệu thành công ({$created->count()} file)"
            : 'Upload tài liệu thành công';

        return $this->redirectToIndex($class->id, $request)->with('success', $message);
    }

    public function destroy(Request $request, Material $material)
    {
        Gate::authorize('delete', $material);

        $classId = $material->course_class_id;
        $this->materialService->deleteMaterial($material);

        return $this->redirectToIndex($classId, $request)->with('success', 'Xóa tài liệu thành công');
    }

    private function redirectToIndex(int $classId, Request $request)
    {
        $params = array_filter([
            'class'  => $classId,
            'search' => $request->input('search'),
            'type'   => $request->input('type'),
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()->route('teacher.materials.index', $params);
    }
}
