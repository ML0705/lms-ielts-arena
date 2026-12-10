<?php

namespace App\Http\Controllers\TA;

use App\Http\Controllers\Controller;
use App\Http\Requests\TA\RetestScoreRequest;
use App\Models\CourseClass;
use App\Models\User;
use App\Services\ReservationService;
use DomainException;

// [M2 - Người 2] Quy trình 2.1.16: Học viên của lớp - Bảo lưu / Hủy / Test lại.
// Route gắn middleware 'role:ta' và 'class.assigned' (Trợ lý chỉ thao tác lớp mình phụ trách).
class ReservationController extends Controller
{
    public function __construct(private ReservationService $reservations) {}

    public function index(CourseClass $class)
    {
        $students = $this->reservations->listStudents($class);
        $ended = $class->status === config('lms.class_status_ended');

        return view('ta.classes.reservations', compact('class', 'students', 'ended'));
    }

    public function reserve(CourseClass $class, User $user)
    {
        return $this->run(fn () => $this->reservations->reserve($class, $user), 'Bảo lưu học viên thành công');
    }

    public function cancel(CourseClass $class, User $user)
    {
        return $this->run(fn () => $this->reservations->cancel($class, $user), 'Hủy học viên khỏi lớp thành công');
    }

    public function retestForm(CourseClass $class, User $user)
    {
        try {
            $this->reservations->ensureCanRetest($class, $user);
        } catch (DomainException $e) {
            return redirect()->route('ta.classes.reservations.index', $class)->with('error', $e->getMessage());
        }

        $courseTarget = $this->reservations->courseOverallTarget($class);

        return view('ta.classes.retest', compact('class', 'user', 'courseTarget'));
    }

    public function retestStore(RetestScoreRequest $request, CourseClass $class, User $user)
    {
        try {
            $result = $this->reservations->recordRetest($class, $user, $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('ta.classes.reservations.index', $class)
            ->with('success', "Lưu điểm test lại thành công. Kết quả: {$result->value}");
    }

    private function run(callable $action, string $message)
    {
        try {
            $action();
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
