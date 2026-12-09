<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Services\MaterialService;
use Illuminate\Http\Request;

/**
 * [M3 - Người 3] Quy trình 2.1.9 phía học viên: xem danh sách tài liệu của lớp.
 * Route gắn middleware 'class.access:view' (cho phép xem cả lớp đã kết thúc; học viên bị khóa chỉ xem được lớp đã kết thúc).
 * Tải file qua FileController::material (MaterialPolicy).
 */
class MaterialController extends Controller
{
    public function __construct(private MaterialService $materialService) {}

    public function index(Request $request, CourseClass $class)
    {
        $class->loadMissing('course');

        $search = (string) $request->query('search', '');
        $filterType = (string) $request->query('type', '');

        $data = $this->materialService->getClassMaterialsAndStats($class, $search, $filterType);
        $allowedExtensions = $this->materialService->allowedExtensions();
        $showArchiveFilter = in_array('zip', $allowedExtensions, true) || in_array('rar', $allowedExtensions, true);

        return view('student.materials.index', [
            'class'             => $class,
            'materials'         => $data['materials'],
            'stats'             => $data['stats'],
            'search'            => $search,
            'filterType'        => $filterType,
            'showArchiveFilter' => $showArchiveFilter,
        ]);
    }
}
