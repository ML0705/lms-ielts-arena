<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreAssignmentDistributionRequest;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Services\AssignmentDistributionService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * [M3 - Người 3] Quy trình 2.1.11: Giao bài tập từ Ngân hàng đề cho lớp học và xem lịch sử giao bài.
 */
class AssignmentController extends Controller
{
    public function __construct(private AssignmentDistributionService $distributions) {}

    public function index(CourseClass $class)
    {
        $class->loadCount('students');
        $distributions = $this->distributions->getClassAssignments($class);

        return view('teacher.assignments.index', compact('class', 'distributions'));
    }

    public function globalIndex(Request $request)
    {
        $classId = $request->filled('class_id') ? (int) $request->query('class_id') : null;

        $history = $this->distributions->getTeacherHistory(Auth::user(), $classId);

        return view('teacher.assignments.global_index', [
            'class'         => $history['class'],
            'distributions' => $history['distributions'],
        ]);
    }

    public function assignView(Request $request, Assignment $exam)
    {
        $exam->loadCount(['passages', 'questions']);
        $teacher = Auth::user();

        $classes = $this->distributions->getTeacherClasses($teacher, true);
        $assignmentTypes = $this->distributions->getAssignmentTypes();
        $distributions = $this->distributions->getExamDistributionsForTeacher($exam, $teacher);

        $selectedClass = null;
        $step1Error = null;

        $requestedClassId = $request->query('course_class_id') ?? old('course_class_id');
        if ($request->boolean('step1_submit') && ! $requestedClassId) {
            $step1Error = 'Vui lòng chọn lớp học cần giao trước khi nhấn Tiếp tục.';
        } elseif ($requestedClassId) {
            try {
                $selectedClass = $this->distributions->findAssignedClassOrFail($teacher, (int) $requestedClassId, true);
            } catch (DomainException $e) {
                $step1Error = $e->getMessage();
            }
        }

        return view('teacher.assignments.assign', [
            'exam'            => $exam,
            'classes'         => $classes,
            'selectedClass'   => $selectedClass,
            'assignmentTypes' => $assignmentTypes,
            'distributions'   => $distributions,
            'step1Error'      => $step1Error,
        ]);
    }

    public function validateAssign(StoreAssignmentDistributionRequest $request, Assignment $exam): JsonResponse
    {
        return response()->json([
            'valid'   => true,
            'message' => 'Thông tin cấu hình giao bài hợp lệ.',
        ]);
    }

    public function assignStore(StoreAssignmentDistributionRequest $request, Assignment $exam)
    {
        try {
            $distribution = $this->distributions->distribute($exam, Auth::user(), $request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->route('teacher.assignments.assign', [
                    'exam'            => $exam->id,
                    'course_class_id' => $request->input('course_class_id'),
                ])
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $message = $distribution->status === AssignmentDistribution::STATUS_OPEN
            ? 'Giao bài tập thành công! Bài tập đã được kích hoạt ngay và gửi thông báo đến học viên trong lớp.'
            : 'Giao bài tập thành công! Bài tập đang ở trạng thái "Chưa mở" và sẽ được kích hoạt khi đến thời gian mở bài.';

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', $message);
    }

    public function destroy(AssignmentDistribution $assignment)
    {
        try {
            $this->distributions->cancelDistribution($assignment, Auth::user());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Đã hủy giao bài tập này thành công!');
    }
}
