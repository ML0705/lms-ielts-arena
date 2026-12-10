<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseRequest;
use App\Models\Course;
use App\Services\CourseService;
use DomainException;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function __construct(
        protected CourseService $courseService,
    ) {}

    // Hiển thị danh sách khóa học (2 tab: Đang mở / Đã ẩn)
    public function index(Request $request)
    {
        $tab = $request->input('tab') === 'hidden' ? 'hidden' : 'open';
        $search = trim((string) $request->input('search', ''));

        $data = $this->courseService->listCourses($tab, $search);

        return view('admin.courses.index', [
            'courses' => $data['courses'],
            'openCount' => $data['openCount'],
            'hiddenCount' => $data['hiddenCount'],
            'actionStates' => $data['actionStates'],
            'tab' => $tab,
            'search' => $search,
        ]);
    }

    // Hiển thị form tạo mới khóa học
    public function create()
    {
        return view('admin.courses.create', [
            'nextCode' => $this->courseService->nextCourseCodePreview(),
        ]);
    }

    // Xử lý lưu khóa học mới vào cơ sở dữ liệu
    public function store(CourseRequest $request)
    {
        $this->courseService->create($request->validated());

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'Tạo khóa học thành công');
    }

    // Hiển thị chi tiết khóa học (danh sách lớp thuộc khóa học)
    public function show(Course $course)
    {
        return redirect()->route('admin.classes.index', ['course_id' => $course->id]);
    }

    // Hiển thị form chỉnh sửa khóa học
    public function edit(Course $course)
    {
        if (! $this->courseService->canEdit($course)) {
            return redirect()
                ->route('admin.courses.index', ['tab' => $course->is_hidden ? 'hidden' : 'open'])
                ->with('error', 'Chỉ được sửa khóa học khi chưa có lớp hoặc chỉ có lớp đã kết thúc.');
        }

        return view('admin.courses.edit', compact('course'));
    }

    // Cập nhật dữ liệu khóa học
    public function update(CourseRequest $request, Course $course)
    {
        try {
            $this->courseService->update($course, $request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.courses.index', ['tab' => $course->is_hidden ? 'hidden' : 'open'])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.courses.index', ['tab' => $course->is_hidden ? 'hidden' : 'open'])
            ->with('success', 'Sửa khóa học thành công');
    }

    // Xóa khóa học
    public function destroy(Course $course)
    {
        $tab = $course->is_hidden ? 'hidden' : 'open';

        try {
            $this->courseService->delete($course);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.courses.index', ['tab' => $tab])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.courses.index', ['tab' => $tab])
            ->with('success', 'Xóa khóa học thành công');
    }

    // Ẩn khóa học
    public function hide(Course $course)
    {
        try {
            $this->courseService->hide($course);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.courses.index', ['tab' => 'open'])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.courses.index', ['tab' => 'hidden'])
            ->with('success', 'Ẩn khóa học thành công');
    }

    // Bỏ ẩn khóa học
    public function unhide(Course $course)
    {
        try {
            $this->courseService->unhide($course);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.courses.index', ['tab' => 'hidden'])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.courses.index', ['tab' => 'open'])
            ->with('success', 'Bỏ ẩn khóa học thành công');
    }
}
