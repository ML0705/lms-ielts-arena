<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ExtensionRequest;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\CourseClass;
use App\Services\DeadlineService;
use App\Services\ExtensionService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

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
        $distribution->loadMissing('lessonSession', 'assignment');
        abort_unless((int) $distribution->lessonSession?->course_class_id === (int) $class->id, 404);

        $backUrl = $this->assignmentDetailUrl($class, $distribution);
        if ($reason = $this->extensions->reasonCannotRequest($distribution, Auth::user())) {
            return redirect($backUrl)->with('error', $reason);
        }

        $currentDeadline = $this->deadlines->forStudent($distribution, Auth::id());

        return view('student.extensions.create', compact('class', 'distribution', 'currentDeadline', 'backUrl'));
    }

    public function store(ExtensionRequest $request, CourseClass $class, AssignmentDistribution $distribution)
    {
        $distribution->loadMissing('lessonSession');
        abort_unless((int) $distribution->lessonSession?->course_class_id === (int) $class->id, 404);

        try {
            $this->extensions->request($distribution, Auth::user(), $request->validated(), $request->file('evidence'));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect($this->assignmentDetailUrl($class, $distribution))
            ->with('success', 'Gửi yêu cầu gia hạn thành công');
    }

    /** Học viên tự xóa yêu cầu gia hạn đang Chờ duyệt (không muốn gia hạn nữa) */
    public function destroy(CourseClass $class, AssignmentDistribution $distribution, AssignmentExtension $extension)
    {
        $distribution->loadMissing('lessonSession');
        abort_unless((int) $distribution->lessonSession?->course_class_id === (int) $class->id, 404);
        abort_unless((int) $extension->assignment_distribution_id === (int) $distribution->id, 404);

        try {
            $this->extensions->cancel($extension, Auth::user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect($this->assignmentDetailUrl($class, $distribution))
            ->with('success', 'Đã xóa yêu cầu gia hạn.');
    }

    private function assignmentDetailUrl(CourseClass $class, AssignmentDistribution $distribution): string
    {
        if (Route::has('student.classes.assignments.show')) {
            return route('student.classes.assignments.show', [$class, $distribution]);
        }

        if (Route::has('student.classes.assignments.detail')) {
            return route('student.classes.assignments.detail', [$class, $distribution]);
        }

        return route('student.classes.show', $class);
    }
}
