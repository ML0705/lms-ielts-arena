<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ExtensionRequest;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Services\DeadlineService;
use App\Services\ExtensionService;
use DomainException;
use Illuminate\Support\Facades\Auth;

// [M3 - Người 3] Quy trình 2.1.18 phía học viên: xin gia hạn nộp bài.
// Route gắn 'role:student' và 'class.access' (chỉ học viên Đang học / Tiếp tục học, tài khoản không bị khóa).
class ExtensionController extends Controller
{
    public function __construct(
        private ExtensionService $extensions,
        private DeadlineService $deadlines,
    ) {}

    public function create(CourseClass $class, AssignmentDistribution $distribution)
    {
        abort_unless($distribution->lessonSession->course_class_id === $class->id, 404);
        $currentDeadline = $this->deadlines->forStudent($distribution, Auth::id());

        return view('student.extensions.create', compact('class', 'distribution', 'currentDeadline'));
    }

    public function store(ExtensionRequest $request, CourseClass $class, AssignmentDistribution $distribution)
    {
        abort_unless($distribution->lessonSession->course_class_id === $class->id, 404);
        try {
            $this->extensions->request($distribution, Auth::user(), $request->validated(), $request->file('evidence'));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('student.classes.assignments.show', [$class, $distribution])
            ->with('success', 'Gửi yêu cầu gia hạn thành công');
    }
}
