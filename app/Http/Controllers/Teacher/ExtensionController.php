<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ExtensionDecisionRequest;
use App\Models\AssignmentExtension;
use App\Models\CourseClass;
use App\Services\ExtensionService;
use DomainException;
use Illuminate\Support\Facades\Auth;

// [M3 - Người 3] Quy trình 2.1.18 phía giáo viên: danh sách yêu cầu gia hạn của lớp, duyệt / từ chối.
// Route gắn 'role:teacher' và 'class.assigned'.
class ExtensionController extends Controller
{
    public function __construct(private ExtensionService $extensions) {}

    public function index(CourseClass $class)
    {
        $tab = in_array(request('tab'), [AssignmentExtension::APPROVED, AssignmentExtension::REJECTED], true)
            ? request('tab') : AssignmentExtension::PENDING;

        $extensions = AssignmentExtension::with('student', 'distribution.assignment')
            ->whereHas('distribution.lessonSession', fn ($q) => $q->where('course_class_id', $class->id))
            ->where('status', $tab)->latest('requested_at')->paginate(20);

        return view('teacher.extensions.index', compact('class', 'extensions', 'tab'));
    }

    public function approve(ExtensionDecisionRequest $request, CourseClass $class, AssignmentExtension $extension)
    {
        return $this->decide($class, $extension,
            fn () => $this->extensions->approve($extension, Auth::user(), $request->validated('approved_deadline')),
            'Duyệt gia hạn thành công');
    }

    public function reject(ExtensionDecisionRequest $request, CourseClass $class, AssignmentExtension $extension)
    {
        return $this->decide($class, $extension,
            fn () => $this->extensions->reject($extension, Auth::user(), $request->validated('reject_reason')),
            'Từ chối gia hạn thành công');
    }

    private function decide(CourseClass $class, AssignmentExtension $extension, callable $action, string $message)
    {
        abort_unless($extension->distribution->lessonSession->course_class_id === $class->id, 404);
        try {
            $action();
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
