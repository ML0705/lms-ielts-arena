<?php

namespace App\Http\Controllers\Student;

use App\Enums\ClassMemberStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\CourseClass;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\Submission;
use App\Models\Material;
use App\Services\DeadlineService;
use App\Services\ExtensionService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ClassController extends Controller
{
    // Danh sách lớp học ngoài Dashboard
    public function index(Request $request)
    {
        $user = Auth::user();
        $search = trim($request->input('search', ''));
        $isAccountLocked = $user->status === User::STATUS_INACTIVE;

        $classes = $user->courseClasses()
            ->with(['course'])
            ->withCount('students')
            ->when($search, function ($query) use ($search) {
                return $query->where('class_name', 'LIKE', "%{$search}%");
            })
            ->get()
            ->filter(function ($class) use ($isAccountLocked) {
                $memberStatus = $class->pivot?->status
                    ? ClassMemberStatus::tryFrom($class->pivot->status)
                    : null;

                if ($memberStatus === ClassMemberStatus::Huy) {
                    return false;
                }

                if ($isAccountLocked) {
                    return (bool) $memberStatus?->isFinished();
                }

                return true;
            })
            ->values();

        return view('student.dashboard', compact('classes', 'isAccountLocked'));
    }

    // Không gian lớp học - Danh sách bài tập
    public function show(CourseClass $class)
    {
        if (!$class->users()->where('user_id', Auth::id())->exists()) {
            abort(403, 'Bạn không có quyền truy cập lớp học này.');
        }

        $distributions = AssignmentDistribution::whereHas('lessonSession', function ($query) use ($class) {
            $query->where('course_class_id', $class->id);
        })
        ->with(['assignment', 'type', 'lessonSession', 'submissions' => function($query) {
            $query->where('user_id', Auth::id());
        }])
        ->get();

        $deadlines = app(DeadlineService::class);
        $studentDeadlines = [];
        foreach ($distributions as $dist) {
            $studentDeadlines[$dist->id] = $deadlines->forStudent($dist, Auth::id());
        }

        // ĐOẠN MỚI ĐÃ SỬA (Khớp với cấu trúc thư mục chứa file index.blade.php của bạn):
        return view('student.classes.assignments.index', compact('class', 'distributions', 'studentDeadlines'));
    }

    // Chi tiết bài tập & Lịch sử lượt làm bài
    public function assignmentDetail($classId, $distributionId)
    {
        $distribution = AssignmentDistribution::with(['assignment', 'type', 'lessonSession'])->findOrFail($distributionId);
        $class = CourseClass::findOrFail($classId);
        abort_unless((int) $distribution->lessonSession?->course_class_id === (int) $class->id, 404);

        $student = Auth::user();
        $deadlines = app(DeadlineService::class);
        $studentDeadline = $deadlines->forStudent($distribution, $student->id);
        $canRequestExtension = app(ExtensionService::class)->canRequest($distribution, $student);
        $canRevealAnswers = $deadlines->canRevealAnswers($distribution);

        $extensions = AssignmentExtension::where('assignment_distribution_id', $distribution->id)
            ->where('user_id', $student->id)
            ->latest('requested_at')
            ->latest('id')
            ->get();

        $submissions = Submission::where('user_id', $student->id)
            ->where('assignment_distribution_id', $distributionId)
            ->orderBy('attempt_number', 'asc')
            ->get();

        $attemptedCount = $submissions->count();
        $now = now();
        $isOpen = true;

        if ($distribution->open_time && $now->lt($distribution->open_time)) $isOpen = false;
        if ($studentDeadline && $now->gt($studentDeadline)) $isOpen = false;
        if ($distribution->max_attempts && $attemptedCount >= $distribution->max_attempts) $isOpen = false;

        $buttonState = [
            'status' => $isOpen ? 'enabled' : 'disabled',
            'class' => $isOpen ? ($attemptedCount > 0 ? 'btn-outline-primary' : 'btn-primary') : 'btn-secondary',
            'text' => $isOpen ? ($attemptedCount > 0 ? 'LÀM LẠI BÀI' : 'BẮT ĐẦU LÀM BÀI') : 'BÀI TẬP ĐANG KHÓA',
            'link' => route('student.classes.assignments.take', [$classId, $distributionId])
        ];

        return view('student.classes.assignments.detail', compact(
            'class',
            'distribution',
            'submissions',
            'buttonState',
            'studentDeadline',
            'canRequestExtension',
            'canRevealAnswers',
            'extensions'
        ));
    }

    // Giao diện làm bài thi
    public function takeAssignment(CourseClass $class, AssignmentDistribution $distribution)
    {
        if (!$class->users()->where('user_id', Auth::id())->exists()) {
            abort(403, 'Bạn không có quyền truy cập lớp học này.');
        }

        $distribution->load(['assignment.questions.options', 'assignment.questions.keywords', 'lessonSession']);

        return view('student.classes.assignments.take', compact('class', 'distribution'));
    }

    public function feedbackChat(CourseClass $class, AssignmentDistribution $distribution, $submissionId)
    {
        if (!$class->users()->where('user_id', Auth::id())->exists()) {
            abort(403, 'Bạn không có quyền truy cập.');
        }

        $submission = $distribution->submissions()
            ->where('user_id', Auth::id())
            ->where('id', $submissionId)
            ->firstOrFail();

        // Lấy lịch sử đoạn chat của bài làm này
        $chats = \App\Models\Feedback::where('submission_id', $submission->id)
            ->with('user')
            ->orderBy('created_at', 'asc')
            ->get();

        return view('student.classes.assignments.feedback', compact('class', 'distribution', 'submission', 'chats'));
    }

    // Xử lý gửi tin nhắn từ Học viên
    public function sendFeedback(Request $request, $classId, $distributionId, $submissionId)
    {
        $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        // Đảm bảo đúng bài làm của chính học viên này
        $submission = Submission::where('user_id', Auth::id())
            ->where('id', $submissionId)
            ->firstOrFail();

        \App\Models\Feedback::create([
            'content' => $request->input('content'),
            'user_id' => Auth::id(),
            'submission_id' => $submission->id,
        ]);

        $distribution = AssignmentDistribution::with('assignment', 'teacher')->find($distributionId);
        if ($distribution?->teacher) {
            app(NotificationService::class)->send(
                'Học viên gửi thắc mắc về bài tập',
                Auth::user()->name . " đã gửi thắc mắc trong bài {$distribution->assignment?->title}.",
                $distribution->teacher,
                Auth::id(),
                'feedback_student_question',
                meta: ['class_id' => (int) $classId, 'submission_id' => $submission->id]
            );
        }

        return redirect()->back()->with('success', 'Gửi phản hồi đến giảng viên thành công!');
    }

    public function materials(Request $request, $classId)
    {
        $student = Auth::user();

        // Xác thực học viên có thuộc lớp học này không để bảo mật dữ liệu
        $class = CourseClass::where('id', $classId)
            ->whereHas('users', fn($q) => $q->where('user_id', $student->id))
            ->firstOrFail();

        $search     = $request->get('search', '');
        $filterType = $request->get('type', '');

        // 1. Thống kê số lượng file theo từng định dạng từ toàn bộ tài liệu của lớp
        $allMaterials = $class->materials()->get();
        $stats = [
            'total' => $allMaterials->count(),
            'pdf'   => $allMaterials->filter(fn($m) => strtolower(pathinfo($m->file_path, PATHINFO_EXTENSION)) === 'pdf')->count(),
            'word'  => $allMaterials->filter(fn($m) => in_array(strtolower(pathinfo($m->file_path, PATHINFO_EXTENSION)), ['doc', 'docx']))->count(),
            'excel' => $allMaterials->filter(fn($m) => in_array(strtolower(pathinfo($m->file_path, PATHINFO_EXTENSION)), ['xls', 'xlsx']))->count(),
            'ppt'   => $allMaterials->filter(fn($m) => in_array(strtolower(pathinfo($m->file_path, PATHINFO_EXTENSION)), ['ppt', 'pptx']))->count(),
        ];

        // 2. Tạo query lấy danh sách tài liệu chính có áp dụng tìm kiếm & bộ lọc dropdown
        $query = $class->materials();

        if (!empty($search)) {
            $query->where('title', 'like', '%' . $search . '%');
        }

        if (!empty($filterType)) {
            switch ($filterType) {
                case 'pdf':
                    $query->where('file_path', 'like', '%.pdf');
                    break;
                case 'word':
                    $query->where(fn($q) => $q->where('file_path', 'like', '%.doc')->orWhere('file_path', 'like', '%.docx'));
                    break;
                case 'excel':
                    $query->where(fn($q) => $q->where('file_path', 'like', '%.xls')->orWhere('file_path', 'like', '%.xlsx'));
                    break;
                case 'powerpoint':
                    $query->where(fn($q) => $q->where('file_path', 'like', '%.ppt')->orWhere('file_path', 'like', '%.pptx'));
                    break;
                case 'image':
                    $query->where(fn($q) => $q->where('file_path', 'like', '%.jpg')->orWhere('file_path', 'like', '%.jpeg')->orWhere('file_path', 'like', '%.png'));
                    break;
                case 'archive':
                    $query->where(fn($q) => $q->where('file_path', 'like', '%.zip')->orWhere('file_path', 'like', '%.rar'));
                    break;
            }
        }

        // Phân trang dữ liệu giống như bên giáo viên
        $materials = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('student.materials.index', compact('class', 'materials', 'stats', 'search', 'filterType'));
    }

    /**
     * Xử lý tải tài liệu an toàn cho Học viên
     */
    public function downloadMaterial(Material $material)
    {
        $student = Auth::user();

        // Kiểm tra xem học viên có thực sự thuộc lớp sở hữu tài liệu này không
        CourseClass::whereHas('users', fn($q) => $q->where('user_id', $student->id))
            ->findOrFail($material->course_class_id);

        if (!Storage::disk('local')->exists($material->file_path)) {
            return back()->with('error', 'Tệp tin không tồn tại hoặc đã bị xóa khỏi hệ thống.');
        }

        $fullPath = Storage::disk('local')->path($material->file_path);
        $ext      = pathinfo($material->file_path, PATHINFO_EXTENSION);
        $fileName = $material->title . '.' . $ext;

        return response()->download($fullPath, $fileName);
    }

    /**
     * Hiển thị kết quả tổng kết cá nhân của Học viên
     */
    public function summary(CourseClass $class)
    {
        $student = Auth::user();
        $classId = $class->id;

        // 2. Lấy kết quả học tập từ bảng learning_results
        $learningResult = \App\Models\LearningResult::where('user_id', $student->id)
            ->where('course_class_id', $classId)
            ->first();

        // 3. Kiểm tra logic phê duyệt: Phải tồn tại bản ghi và có trạng thái là 'Đã duyệt'
        $isApproved = $learningResult && $learningResult->approval_status === 'Đã duyệt';

        // 4. Tính toán dữ liệu chuyên cần & bài tập thực tế để hiển thị chi tiết cho học viên
        $lessonSessionIds = \App\Models\LessonSession::where('course_class_id', $classId)->pluck('id');
        
        // Tính số buổi vắng
        $totalAbsent = \App\Models\Attendance::where('user_id', $student->id)
            ->whereIn('lesson_session_id', $lessonSessionIds)
            ->whereIn('status', ['absent', 'Vắng'])
            ->count();

        // Tính số bài tập thiếu
        $distributionIds = \App\Models\AssignmentDistribution::whereIn('lesson_session_id', $lessonSessionIds)->pluck('id');
        $submittedCount = \App\Models\Submission::where('user_id', $student->id)
            ->whereIn('assignment_distribution_id', $distributionIds)
            ->count();
        $totalMissing = max(0, $distributionIds->count() - $submittedCount);

        $finalGrade = $learningResult ? $learningResult->final_grade : null;
        $outputOverall = $class->course->output_overall ?? 0;

        if ($finalGrade !== null && $finalGrade >= $outputOverall) {
            $outputStatus = 'Đạt';
        } else {
            $outputStatus = 'Không đạt';
        }
        // =========================================================================

        // 5. Trả về view tổng kết cá nhân kèm theo các biến trạng thái đầu ra
        return view('student.classes.summary', compact(
            'class',
            'student',
            'isApproved', 
            'totalAbsent', 
            'totalMissing', 
            'finalGrade', 
            'outputOverall', 
            'outputStatus',
            'learningResult'
        ));
    }
}
