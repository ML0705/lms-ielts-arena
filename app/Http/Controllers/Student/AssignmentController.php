<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Services\StudentExamService;
use DomainException;
use Illuminate\Support\Facades\Auth;

/**
 * [M4 - Người 4] Quy trình 2.1.12: Danh sách bài tập, chi tiết bài tập và giao diện làm bài của Học viên.
 */
class AssignmentController extends Controller
{
    public function __construct(private StudentExamService $examService) {}

    public function index(CourseClass $class)
    {
        $data = $this->examService->listDistributions($class, Auth::user());

        return view('student.classes.assignments.index', array_merge(['class' => $class], $data));
    }

    public function detail(CourseClass $class, AssignmentDistribution $distribution)
    {
        $data = $this->examService->detailData($class, $distribution, Auth::user());

        return view('student.classes.assignments.detail', $data);
    }

    public function take(CourseClass $class, AssignmentDistribution $distribution)
    {
        try {
            $data = $this->examService->startExam($class, $distribution, Auth::user());
        } catch (DomainException $e) {
            return redirect()
                ->route('student.classes.assignments.detail', [$class->id, $distribution->id])
                ->with('error', $e->getMessage());
        }

        return view('student.classes.assignments.take', $data);
    }
}
