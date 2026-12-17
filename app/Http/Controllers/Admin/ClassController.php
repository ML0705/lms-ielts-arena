<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClassRequest;
use App\Models\CourseClass;
use App\Services\ClassService;
use DomainException;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    public function __construct(
        protected ClassService $classService,
    ) {}

    /**
     * TÍNH NĂNG 1: QUẢN LÝ THÔNG TIN LỚP HỌC (2.1.4 CRUD)
     */

    // GET /admin/classes - Danh sách lớp học
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $courseId = $request->filled('course_id') ? $request->integer('course_id') : null;
        $tab = $request->input('tab') === 'hidden' ? 'hidden' : 'open';

        $data = $this->classService->listClasses($courseId, $search, 10, $tab);

        return view('admin.classes.index', [
            'classes' => $data['classes'],
            'tab' => $tab,
            'openCount' => $data['openCount'],
            'hiddenCount' => $data['hiddenCount'],
            'courses' => $data['courses'],
            'selectedCourse' => $data['selectedCourse'],
            'actionStates' => $data['actionStates'],
            'search' => $search,
            'courseId' => $courseId,
        ]);
    }

    // GET /admin/classes/create - Giao diện tạo lớp học mới
    public function create(Request $request)
    {
        $courses = $this->classService->visibleCourses();
        $selectedCourseId = $request->filled('course_id') ? $request->integer('course_id') : null;

        if ($selectedCourseId && ! $courses->contains('id', $selectedCourseId)) {
            $selectedCourseId = null;
        }

        return view('admin.classes.create', [
            'courses' => $courses,
            'selectedCourseId' => $selectedCourseId,
            'courseMetadata' => $this->classService->courseFormMetadata($courses),
        ]);
    }

    // POST /admin/classes - Lưu lớp học mới
    public function store(ClassRequest $request)
    {
        try {
            $class = $this->classService->create($request->validated());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()
            ->route('admin.classes.index', ['course_id' => $class->course_id])
            ->with('success', 'Tạo lớp học thành công')
            ->with('created_class_id', $class->id)
            ->with('created_class_name', $class->class_name);
    }

    // GET /admin/classes/{class} - Chuyển sang quản lý thành viên lớp học
    public function show(CourseClass $class)
    {
        return redirect()->route('admin.classes.members', $class->id);
    }

    // GET /admin/classes/{class}/edit - Giao diện chỉnh sửa lớp học
    public function edit(CourseClass $class)
    {
        if (! $this->classService->canEdit($class)) {
            return redirect()
                ->route('admin.classes.index', ['course_id' => $class->course_id])
                ->with('error', $this->classService->modificationBlockingReason($class));
        }

        $course = $class->course;
        $courses = collect($course ? [$course] : []);
        $schedule = $class->studyDayList() ?: (int) $class->sessions_per_week;
        $calculatedEndDate = ($course && $class->start_date && $schedule)
            ? $this->classService->calculateEndDate($course, $class->start_date, $schedule)?->format('Y-m-d')
            : $class->end_date?->format('Y-m-d');

        return view('admin.classes.edit', [
            'class' => $class,
            'courses' => $courses,
            'courseMetadata' => $this->classService->courseFormMetadata($courses),
            'calculatedEndDate' => $calculatedEndDate,
        ]);
    }

    // PUT /admin/classes/{class} - Cập nhật thông tin lớp học
    public function update(ClassRequest $request, CourseClass $class)
    {
        try {
            $this->classService->update($class, $request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.classes.index', ['course_id' => $class->course_id])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.classes.index', ['course_id' => $class->course_id])
            ->with('success', 'Cập nhật lớp học thành công');
    }

    // PATCH /admin/classes/{class}/hide - Ẩn lớp học (lớp chưa có thành viên hoặc lớp đã kết thúc)
    public function hide(CourseClass $class)
    {
        try {
            $this->classService->hide($class);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.classes.index', ['course_id' => $class->course_id])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.classes.index', ['course_id' => $class->course_id, 'tab' => 'hidden'])
            ->with('success', 'Ẩn lớp học thành công');
    }

    // PATCH /admin/classes/{class}/unhide - Bỏ ẩn lớp học
    public function unhide(CourseClass $class)
    {
        try {
            $this->classService->unhide($class);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.classes.index', ['course_id' => $class->course_id, 'tab' => 'hidden'])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.classes.index', ['course_id' => $class->course_id])
            ->with('success', 'Bỏ ẩn lớp học thành công');
    }

    // DELETE /admin/classes/{class} - Xóa lớp học
    public function destroy(CourseClass $class)
    {
        $courseId = $class->course_id;

        try {
            $this->classService->delete($class);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.classes.index', ['course_id' => $courseId])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.classes.index', ['course_id' => $courseId])
            ->with('success', 'Xóa lớp học thành công');
    }
}
