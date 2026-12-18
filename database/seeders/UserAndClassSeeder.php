<?php

namespace Database\Seeders;

use App\Services\IeltsScoreService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * DỮ LIỆU DEMO SẢN PHẨM
 * ------------------------------------------------------------------
 * Chạy:  php artisan migrate:fresh --seed
 * Mật khẩu chung cho mọi tài khoản: 12345678
 *
 * Toàn bộ ngày tháng tính TƯƠNG ĐỐI theo ngày chạy seed, nên lúc nào chạy lại
 * thì lớp "đang diễn ra" vẫn đang diễn ra, lớp "đã kết thúc" vẫn nằm trong quá khứ.
 *
 *  - 5 khóa học (1 khóa ẩn), 7 lớp: 2 lớp ĐÃ KẾT THÚC, 3 lớp ĐANG DIỄN RA (1 lớp sắp khai giảng),
 *    1 lớp mới chưa có thành viên (có nút Sửa, Xóa, Ẩn) và 1 lớp đã ẩn
 *  - Mỗi lớp có thứ học + khung giờ 2 tiếng; tên lớp theo quy tắc "Tên khóa học - KX"
 *  - 3 giảng viên, 3 trợ lý; giảng viên / trợ lý phụ trách nhiều lớp
 *  - Mỗi lớp có nhiều buổi học (12 – 24 buổi), buổi đã qua đã được điểm danh
 *  - 5 email thật của học viên dùng để demo các nghiệp vụ gửi mail
 */
class UserAndClassSeeder extends Seeder
{
    private Carbon $now;

    private Carbon $today;

    /** [classId => [ ['id' => .., 'date' => Carbon], ... ]] */
    private array $sessions = [];

    /** [assignmentId => [ ['id','skill','type','points','options' => [letter => [id, correct]], 'keywords' => [order => kw]] ]] */
    private array $questionsOf = [];

    private string $speakingDemoPath = 'submissions/speaking/demo_speaking.wav';

    public function run(): void
    {
        $this->now = Carbon::now();
        $this->today = Carbon::today();

        // ==========================================
        // 1. SEED BẢNG VAI TRÒ (ROLES)
        // ==========================================
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'assistant', 'created_at' => now(), 'updated_at' => now()], // Trợ lý lớp học (TA)
            ['id' => 4, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ==========================================
        // 2. SEED BẢNG KỸ NĂNG (SKILLS)
        // ==========================================
        DB::table('skills')->insert([
            ['id' => 1, 'name' => 'Listening', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Reading', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'Writing', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'Speaking', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ==========================================
        // 3. SEED BẢNG TRÌNH ĐỘ (QUALIFICATIONS)
        // ==========================================
        DB::table('qualifications')->insert([
            ['id' => 1, 'expert_level' => 'IELTS 7.5 Certificate', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'expert_level' => 'IELTS 8.5 Master', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'expert_level' => 'IELTS 8.0 + TESOL', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ==========================================
        // 4. SEED BẢNG LOẠI BÀI TẬP (ASSIGNMENT_TYPES)
        // ==========================================
        DB::table('assignment_types')->insert([
            ['id' => 1, 'name' => 'Bài tập về nhà', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Bài tập trên lớp', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->seedUsers();
        $this->seedCoursesAndClasses();
        $this->seedLessonSessionsAndAttendances();
        $this->seedLeaveRequests();
        $this->seedMaterials();
        $this->seedQuestionBank();
        $this->seedDistributionsAndSubmissions();
        $this->seedLearningResults();
        $this->seedNotifications();
    }

    // =====================================================================
    // 5. NGƯỜI DÙNG
    // =====================================================================
    private function seedUsers(): void
    {
        $password = Hash::make('12345678');
        $u = fn ($id, $name, $gender, $dob, $phone, $email, $role, $qual = null, $status = 'active') => [
            'id' => $id, 'name' => $name, 'gender' => $gender, 'dob' => $dob, 'phone' => $phone,
            'avatar' => null, 'email' => $email, 'password' => $password, 'status' => $status,
            'role_id' => $role, 'qualification_id' => $qual,
            'created_at' => now(), 'updated_at' => now(),
        ];

        DB::table('users')->insert([
            // --- Quản trị viên ---
            $u(1, 'Quản trị viên Hệ thống', 'Nam', '1995-01-01', '0912345678', 'admin@gmail.com', 1),

            // --- Giảng viên / Trợ lý chính (giữ email cũ) ---
            $u(2, 'Thầy Nguyễn Học Anh', 'Nam', '1990-05-15', '0988888888', 'giangvien@gmail.com', 2, 2),
            $u(3, 'Cô Lê Trợ Lý (TA)', 'Nữ', '2001-08-25', '0966666666', 'troly@gmail.com', 3, 1),

            // --- 5 học viên dùng email thật (nhận mail xác nhận) ---
            $u(4, 'Trần Ngọc Phương', 'Nữ', '2004-10-20', '0977777777', 'phuongtn.bws@gmail.com', 4),
            $u(5, 'Nguyễn Thị Hà My', 'Nữ', '2004-03-12', '0977777778', '26a4041709@hvnh.edu.vn', 4),
            $u(6, 'Nguyễn Thị Mai Loan', 'Nữ', '2005-07-18', '0977777779', 'loanntm2005@gmail.com', 4),
            $u(7, 'Phạm Phương Anh', 'Nữ', '2005-01-31', '0977777780', 'phuonganh310105@gmail.com', 4),
            $u(8, 'Lại Thùy Linh', 'Nữ', '2005-10-17', '0977777781', 'laithuylinh1710@gmail.com', 4),

            // --- Giảng viên khác ---
            $u(9, 'Cô Trần Minh Thư', 'Nữ', '1988-11-02', '0981000002', 'giangvien2@example.com', 2, 3),
            $u(10, 'Thầy Phạm Quốc Bảo', 'Nam', '1992-04-09', '0981000003', 'giangvien3@example.com', 2, 1),

            // --- Trợ lý khác ---
            $u(11, 'Cô Đỗ Thu Hằng (TA)', 'Nữ', '2000-06-14', '0962000002', 'troly2@example.com', 3, 1),
            $u(12, 'Thầy Vũ Đức Minh (TA)', 'Nam', '1999-12-01', '0962000003', 'troly3@example.com', 3, 1),

            // --- Học viên khác (email @example.com: không gửi mail ra ngoài) ---
            $u(13, 'Hoàng Văn Nam', 'Nam', '2003-02-11', '0970000013', 'hocvien01@example.com', 4),
            $u(14, 'Đặng Thị Thu Trang', 'Nữ', '2004-05-23', '0970000014', 'hocvien02@example.com', 4),
            $u(15, 'Bùi Quang Huy', 'Nam', '2002-09-30', '0970000015', 'hocvien03@example.com', 4, null, 'inactive'), // tài khoản đã khóa
            $u(16, 'Ngô Thị Lan', 'Nữ', '2004-08-08', '0970000016', 'hocvien04@example.com', 4),
            $u(17, 'Trịnh Minh Đức', 'Nam', '2003-12-19', '0970000017', 'hocvien05@example.com', 4),
            $u(18, 'Phan Thị Ngọc Ánh', 'Nữ', '2005-03-03', '0970000018', 'hocvien06@example.com', 4),
            $u(19, 'Lý Văn Khánh', 'Nam', '2004-07-07', '0970000019', 'hocvien07@example.com', 4),
            $u(20, 'Võ Thị Kim Ngân', 'Nữ', '2005-11-21', '0970000020', 'hocvien08@example.com', 4),
            $u(21, 'Đinh Công Sơn', 'Nam', '2003-04-15', '0970000021', 'hocvien09@example.com', 4),
            $u(22, 'Mai Thị Hồng', 'Nữ', '2004-01-26', '0970000022', 'hocvien10@example.com', 4),
            $u(23, 'Dương Tuấn Kiệt', 'Nam', '2005-06-02', '0970000023', 'hocvien11@example.com', 4),
            $u(24, 'Cao Thị Yến', 'Nữ', '2004-09-12', '0970000024', 'hocvien12@example.com', 4),
        ]);
    }

    // =====================================================================
    // 6. KHÓA HỌC, LỚP HỌC & THÀNH VIÊN LỚP
    // =====================================================================
    private function seedCoursesAndClasses(): void
    {
        $course = fn ($id, $name, $desc, $target, $duration, $hidden = false) => [
            'id' => $id, 'name' => $name, 'description' => $desc,
            'output_target' => "Cam kết đầu ra tối thiểu IELTS Band {$target}",
            'target_listening' => $target, 'target_reading' => $target,
            'target_writing' => $target, 'target_speaking' => $target,
            'output_overall' => $target, 'duration' => (string) $duration, 'is_hidden' => $hidden,
            'created_at' => now(), 'updated_at' => now(),
        ];

        // duration = số giờ; 2 giờ / buổi => 24h = 12 buổi, 32h = 16 buổi, 48h = 24 buổi
        DB::table('courses')->insert([
            $course(1, 'IELTS Nền Tảng 5.0', 'Xây nền ngữ pháp, từ vựng và làm quen 4 kỹ năng IELTS cho người mới bắt đầu.', 5.0, 24),
            $course(2, 'IELTS Trung Cấp 6.0', 'Củng cố chiến lược làm bài, luyện đề Listening/Reading và cấu trúc Writing Task 1, 2.', 6.0, 32),
            $course(3, 'IELTS Chuyên Sâu 6.5+', 'Khóa học bứt tốc giúp học viên nắm vững kỹ năng xử lý cả 4 đề thi IELTS.', 6.5, 48),
            $course(4, 'IELTS Cấp Tốc 7.0', 'Luyện đề cường độ cao trước kỳ thi (khóa đang tạm ẩn, chưa mở lớp).', 7.0, 40, true),
            $course(5, 'IELTS Speaking Chuyên Đề', 'Khóa bổ trợ phát âm và phản xạ Speaking Part 1 – 3 (chưa mở lớp).', 6.0, 20),
        ]);

        // Lịch lớp: [id, mã lớp, khóa, ngày mở lớp (so với hôm nay), thứ học (1 = Thứ 2 ... 7 = Chủ nhật),
        //            giờ bắt đầu (mỗi buổi 2 tiếng), phòng, trạng thái, ẩn]
        // Tên lớp tự sinh theo quy tắc "Tên khóa học - KX" (X là số thứ tự lớp trong khóa)
        $classes = [
            [1, 'INT01', 1, -120, [2, 4], '18:00', 'Phòng 101', 'Đã kết thúc', false],
            [2, 'ITC01', 2, -100, [1, 3, 5], '19:30', 'Phòng Lab 201', 'Đã kết thúc', false],
            [3, 'ICS01', 3, -35, [1, 3, 5], '20:00', 'Phòng Lab 202', 'Đang diễn ra', false],
            [4, 'ITC02', 2, -14, [2, 6], '18:00', 'Phòng 105', 'Đang diễn ra', false],
            [5, 'INT02', 1, 7, [3, 7], '09:00', 'Phòng 101', 'Đang diễn ra', false],   // sắp khai giảng
            [6, 'ICS02', 3, 21, [2, 4, 6], '20:00', 'Phòng Lab 202', 'Đang diễn ra', false], // chưa có thành viên: Sửa, Xóa, Ẩn
            [7, 'INT03', 1, 30, [7], '08:00', 'Phòng 103', 'Đang diễn ra', true],      // lớp đã ẩn (chưa có thành viên)
        ];
        $courseNames = DB::table('courses')->pluck('name', 'id');
        $hours = DB::table('courses')->pluck('duration', 'id');
        $seqInCourse = [];

        foreach ($classes as [$id, $code, $courseId, $startOffset, $days, $startTime, $room, $status, $hidden]) {
            $start = $this->today->copy()->addDays($startOffset);
            $totalSessions = (int) ceil(((int) $hours[$courseId]) / 2);
            $seqInCourse[$courseId] = ($seqInCourse[$courseId] ?? 0) + 1;
            $name = $courseNames[$courseId].' - K'.$seqInCourse[$courseId];

            // Sinh buổi học theo đúng quy tắc của ClassService: lần lượt các thứ đã chọn kể từ ngày mở lớp
            $dates = [];
            for ($date = $start->copy(); count($dates) < $totalSessions; $date->addDay()) {
                if (in_array($date->dayOfWeekIso, $days, true)) {
                    $dates[] = $date->copy();
                }
            }
            foreach ($dates as $date) {
                $this->sessions[$id][] = ['id' => null, 'date' => $date];
            }

            $dayText = implode(', ', array_map(fn ($day) => \App\Models\CourseClass::DAY_LABELS[$day], $days));
            $endTime = Carbon::createFromFormat('H:i', $startTime)->addHours(2)->format('H:i');

            DB::table('course_classes')->insert([
                'id' => $id, 'class_code' => $code, 'class_name' => $name,
                'start_date' => $start->toDateString(), 'end_date' => end($dates)->toDateString(),
                'sessions_per_week' => count($days), 'study_days' => implode(',', $days),
                'start_time' => $startTime, 'end_time' => $endTime, 'room' => $room,
                'description' => "Lịch học {$dayText}, {$startTime} - {$endTime}. Tổng {$totalSessions} buổi.",
                'status' => $status, 'is_hidden' => $hidden, 'course_id' => $courseId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $d = fn (int $offset) => $this->today->copy()->addDays($offset)->toDateString();
        $staff = fn ($classId, $userId) => [
            'course_class_id' => $classId, 'user_id' => $userId, 'status' => null,
            'reserved_at' => null, 'resumed_at' => null,
            're_l' => null, 're_r' => null, 're_w' => null, 're_s' => null, 're_overall' => null,
            'created_at' => now(), 'updated_at' => now(),
        ];
        $member = fn ($classId, $userId, $status, $reserved = null, $resumed = null, $re = null) => [
            'course_class_id' => $classId, 'user_id' => $userId, 'status' => $status,
            'reserved_at' => $reserved, 'resumed_at' => $resumed,
            're_l' => $re, 're_r' => $re, 're_w' => $re, 're_s' => $re, 're_overall' => $re,
            'created_at' => now(), 'updated_at' => now(),
        ];

        DB::table('class_user')->insert([
            // Lớp 1 (đã kết thúc): GV Học Anh (2) + TA Lê Trợ Lý (3)
            $staff(1, 2), $staff(1, 3),
            $member(1, 4, 'Hoàn thành'), $member(1, 6, 'Hoàn thành'), $member(1, 13, 'Không hoàn thành'),
            $member(1, 14, 'Hoàn thành'), $member(1, 15, 'Hoàn thành'),

            // Lớp 2 (đã kết thúc): GV Minh Thư (9) + TA Thu Hằng (11)
            $staff(2, 9), $staff(2, 11),
            $member(2, 5, 'Hoàn thành'), $member(2, 7, 'Hoàn thành'), $member(2, 16, 'Không hoàn thành'),
            $member(2, 17, 'Hoàn thành'),

            // Lớp 3 (đang diễn ra – lớp demo chính): GV Học Anh (2) + TA Lê Trợ Lý (3) + TA Vũ Đức Minh (12)
            $staff(3, 2), $staff(3, 3), $staff(3, 12),
            $member(3, 4, 'Đang học'), $member(3, 5, 'Đang học'),
            $member(3, 6, 'Tiếp tục học', $d(-28), $d(-14), 6.5),   // đã bảo lưu rồi học tiếp
            $member(3, 7, 'Đang học'), $member(3, 8, 'Đang học'),
            $member(3, 18, 'Bảo lưu', $d(-10)),                        // đang bảo lưu
            $member(3, 19, 'Hủy', $d(-20)),                            // đã hủy
            $member(3, 20, 'Đang học'),                                // vắng 3 buổi -> cảnh báo mức 1

            // Lớp 4 (đang diễn ra): GV Quốc Bảo (10) + TA Thu Hằng (11) + TA Lê Trợ Lý (3)
            $staff(4, 10), $staff(4, 11), $staff(4, 3),
            $member(4, 8, 'Đang học'), $member(4, 21, 'Đang học'), $member(4, 22, 'Đang học'), $member(4, 23, 'Đang học'),

            // Lớp 5 (sắp khai giảng): GV Minh Thư (9) + TA Vũ Đức Minh (12)
            $staff(5, 9), $staff(5, 12),
            $member(5, 13, 'Đang học'), $member(5, 24, 'Đang học'),
        ]);
    }

    // =====================================================================
    // 7. BUỔI HỌC & ĐIỂM DANH
    // =====================================================================
    private function seedLessonSessionsAndAttendances(): void
    {
        // Học viên vắng ở buổi thứ mấy (chỉ số bắt đầu từ 0) – còn lại là có mặt
        $absent = [
            1 => [13 => [3, 8], 14 => [1, 4, 6, 9, 10]],          // 14 vắng 5 buổi -> không được đảm bảo đầu ra
            2 => [16 => [2, 7, 12], 7 => [5]],
            3 => [20 => [2, 6, 11], 8 => [9], 5 => [4], 7 => [12]],
            4 => [22 => [1]],
        ];

        // Ai được điểm danh trong khoảng thời gian nào (bảo lưu / hủy thì không điểm danh)
        $windows = [
            1 => [4 => null, 6 => null, 13 => null, 14 => null, 15 => null],
            2 => [5 => null, 7 => null, 16 => null, 17 => null],
            3 => [4 => null, 5 => null, 6 => [-28, -14], 7 => null, 8 => null, 18 => [-10, null], 19 => [-20, null], 20 => null],
            4 => [8 => null, 21 => null, 22 => null, 23 => null],
            5 => [13 => null, 24 => null],
        ];

        foreach ($this->sessions as $classId => &$list) {
            foreach ($list as $idx => &$session) {
                $isPast = $session['date']->lt($this->today);
                $session['id'] = DB::table('lesson_sessions')->insertGetId([
                    'lesson_date' => $session['date']->toDateString(),
                    'course_class_id' => $classId,
                    'attendance_status' => $isPast ? 'Đã điểm danh' : 'chưa điểm danh',
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                if (! $isPast) {
                    continue;
                }

                $rows = [];
                foreach ($windows[$classId] as $userId => $gap) {
                    // gap = [từ ngày, đến ngày) tính theo số ngày so với hôm nay: không đi học trong khoảng này
                    if ($gap !== null) {
                        $from = $this->today->copy()->addDays($gap[0]);
                        $to = $gap[1] === null ? null : $this->today->copy()->addDays($gap[1]);
                        if ($session['date']->gte($from) && ($to === null || $session['date']->lt($to))) {
                            continue;
                        }
                    }
                    $rows[] = [
                        'lesson_session_id' => $session['id'], 'user_id' => $userId,
                        'status' => in_array($idx, $absent[$classId][$userId] ?? [], true) ? 'absent' : 'present',
                        'created_at' => now(), 'updated_at' => now(),
                    ];
                }
                DB::table('attendances')->insert($rows);
            }
        }
        unset($list, $session);
    }

    /** Buổi học thứ $idx của lớp (âm = tính từ buổi đầu tiên chưa diễn ra, -1 là buổi sắp tới) */
    private function session(int $classId, int $idx): array
    {
        if ($idx < 0) {
            $future = array_values(array_filter($this->sessions[$classId], fn ($s) => $s['date']->gte($this->today)));

            return $future[-$idx - 1];
        }

        return $this->sessions[$classId][$idx];
    }

    // =====================================================================
    // 8. ĐƠN XIN NGHỈ HỌC
    // =====================================================================
    private function seedLeaveRequests(): void
    {
        $leave = fn ($userId, $session, $status, $reason, $approver = null) => [
            'reason' => $reason, 'attachment' => null,
            'submitted_at' => $status === 'Nháp' ? null : $session['date']->copy()->subDays(2)->setTime(20, 0),
            'status' => $status, 'user_id' => $userId, 'approver_id' => $approver,
            'lesson_session_id' => $session['id'],
            'created_at' => now(), 'updated_at' => now(),
        ];

        DB::table('leave_requests')->insert([
            $leave(5, $this->session(3, 4), 'Đã duyệt', 'Em bị sốt cao, xin phép nghỉ buổi học này ạ.', 3),
            $leave(7, $this->session(3, 12), 'Từ chối', 'Em bận việc gia đình đột xuất.', 3),
            $leave(4, $this->session(3, -1), 'Chờ duyệt', 'Em có lịch thi học kỳ trùng vào ngày học này, mong thầy cô cho phép em xem lại bài sau ạ.'),
            $leave(8, $this->session(3, -3), 'Nháp', 'Em có lịch khám sức khỏe định kỳ.'),
            $leave(21, $this->session(4, -1), 'Chờ duyệt', 'Em đi công tác cùng công ty 2 ngày.'),
        ]);
    }

    // =====================================================================
    // 9. TÀI LIỆU LỚP HỌC (tạo sẵn file PDF mẫu trong storage để tải được)
    // =====================================================================
    private function seedMaterials(): void
    {
        // Chỉ giảng viên phụ trách lớp được tải tài liệu lên; trợ lý lớp học chỉ xem/tải về
        $files = [
            [3, 2, 'Cẩm nang chiến thuật IELTS Reading & Listening Band 7.0+', 'uploads/materials/demo_cam_nang_reading_listening.pdf'],
            [3, 2, 'Từ vựng chủ đề Environment & Technology', 'uploads/materials/demo_tu_vung_chu_de.pdf'],
            [4, 10, 'Cấu trúc Writing Task 1 - Biểu đồ', 'uploads/materials/demo_writing_task1.pdf'],
            [1, 2, 'Ngữ pháp nền tảng cho IELTS', 'uploads/materials/demo_ngu_phap_nen_tang.pdf'],
            [2, 9, 'Bộ đề Listening luyện tập Section 1 - 4', 'uploads/materials/demo_listening_sections.pdf'],
        ];

        foreach ($files as [$classId, $userId, $title, $path]) {
            Storage::disk('local')->put($path, $this->tinyPdf($title));
            DB::table('materials')->insert([
                'title' => $title, 'uploaded_at' => $this->now->copy()->subDays(5),
                'file_path' => $path, 'file_type' => 'pdf',
                'course_class_id' => $classId, 'user_id' => $userId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // File ghi âm mẫu (1 giây im lặng) dùng cho các bài Speaking đã nộp
        Storage::disk('local')->put($this->speakingDemoPath, $this->silentWav());
    }

    // =====================================================================
    // 10. NGÂN HÀNG ĐỀ: ĐỀ THI, ĐOẠN VĂN, CÂU HỎI, ĐÁP ÁN
    // =====================================================================
    private function seedQuestionBank(): void
    {
        $mc = fn ($text, array $opts, $correct) => ['type' => 'trac_nghiem', 'text' => $text, 'options' => $opts, 'correct' => $correct];
        $tf = fn ($text, bool $isTrue) => ['type' => 'dung_sai', 'text' => $text, 'options' => ['A' => 'True', 'B' => 'False'], 'correct' => $isTrue ? 'A' : 'B'];
        $fill = fn ($text, array $keywords) => ['type' => 'dien_tu', 'text' => $text, 'keywords' => $keywords];
        $writing = fn ($text) => ['type' => 'writing', 'text' => $text];
        $speaking = fn ($text, $seconds) => ['type' => 'speaking', 'text' => $text, 'max' => $seconds];

        $readingText = "Urban gardens have become increasingly popular in large cities around the world. "
            ."Besides providing fresh vegetables, they help reduce the urban heat island effect and give residents a place to meet. "
            ."A 2019 study in Melbourne found that neighbourhoods with community gardens reported 20 percent higher levels of social trust. "
            ."However, critics point out that land in city centres is expensive, and gardens may be replaced by housing projects when demand grows.";

        $bank = [
            // ---------- Đề 1: 4 kỹ năng (GV Học Anh) ----------
            1 => [
                'title' => 'IELTS Mini Test 01 - Đề tổng hợp 4 kỹ năng',
                'description' => 'Bài kiểm tra tiến độ định kỳ 4 kỹ năng chuẩn cấu trúc IELTS.',
                'user_id' => 2,
                'passages' => [
                    [1, 'Part 1', 'Sports Centre Registration', 'Listen to a conversation between a receptionist and a new member of the sports centre.', [
                        $fill('The new swimming pool opens in (1) ______ and the monthly fee is (2) ______ dollars.', [1 => 'October', 2 => '15']),
                        $mc('What does the member want to join first?', ['A' => 'Yoga class', 'B' => 'Swimming club', 'C' => 'Tennis lessons', 'D' => 'Gym membership'], 'B'),
                        $mc('When is the centre closed?', ['A' => 'Monday mornings', 'B' => 'Sunday evenings', 'C' => 'Public holidays', 'D' => 'Every Friday'], 'C'),
                        $fill('Members must bring a (1) ______ to the first session.', [1 => 'towel']),
                    ]],
                    [2, 'Passage 1', 'Urban Gardens', $readingText, [
                        $mc('According to the passage, what is one social benefit of urban gardens?', ['A' => 'Lower food prices', 'B' => 'Higher social trust', 'C' => 'More housing', 'D' => 'Cleaner rivers'], 'B'),
                        $tf('The Melbourne study was carried out in 2019.', true),
                        $tf('Critics believe city-centre land is cheap enough for gardens.', false),
                        $fill('Urban gardens help reduce the urban (1) ______ island effect.', [1 => 'heat']),
                    ]],
                    [3, 'Task 2', 'Writing Task 2', null, [
                        $writing('Some people believe that technology has made traditional classrooms unnecessary. To what extent do you agree or disagree? Write at least 250 words.'),
                    ]],
                    [4, 'Part 2', 'Speaking Part 2', null, [
                        $speaking('Describe a beautiful place you have visited. You should say: where it is, when you went there, what you did there and explain why you think it is beautiful.', 120),
                    ]],
                ],
            ],
            // ---------- Đề 2: Listening + Reading (chấm tự động) ----------
            2 => [
                'title' => 'Listening & Reading Practice 02',
                'description' => 'Đề luyện Listening & Reading, hệ thống tự chấm ngay khi nộp.',
                'user_id' => 2,
                'passages' => [
                    [1, 'Part 2', 'City Museum Tour', 'A tour guide is introducing the City Museum to a group of visitors.', [
                        $mc('Where does the tour begin?', ['A' => 'At the café', 'B' => 'At the main entrance', 'C' => 'In the gift shop', 'D' => 'On the second floor'], 'B'),
                        $fill('The museum was built in (1) ______.', [1 => '1885']),
                        $mc('Which gallery is closed today?', ['A' => 'Modern Art', 'B' => 'Ancient History', 'C' => 'Natural Science', 'D' => 'Photography'], 'D'),
                    ]],
                    [2, 'Passage 2', 'The History of Tea', 'Tea was first drunk in China thousands of years ago. It reached Europe in the 17th century through Dutch traders and quickly became a fashionable drink among the British upper class.', [
                        $tf('Tea reached Europe in the 17th century.', true),
                        $mc('Who first brought tea to Europe?', ['A' => 'British sailors', 'B' => 'Dutch traders', 'C' => 'Chinese monks', 'D' => 'French merchants'], 'B'),
                        $fill('Tea became fashionable among the British (1) ______ class.', [1 => 'upper']),
                    ]],
                ],
            ],
            // ---------- Đề 3: Writing (GV Minh Thư) ----------
            3 => [
                'title' => 'Writing Practice - Task 1 & Task 2',
                'description' => 'Luyện viết Task 1 (biểu đồ) và Task 2 (nghị luận).',
                'user_id' => 9,
                'passages' => [
                    [1, 'Task 1', 'Writing Task 1', 'The chart shows the percentage of households with internet access in three countries from 2000 to 2020.', [
                        $writing('Summarise the information by selecting and reporting the main features, and make comparisons where relevant. Write at least 150 words.'),
                    ]],
                    [2, 'Task 2', 'Writing Task 2', null, [
                        $writing('Many young people today prefer working for themselves rather than for a company. Why is this? Is it a positive or negative development?'),
                    ]],
                ],
            ],
            // ---------- Đề 4: Speaking (GV Quốc Bảo) – chưa giao cho lớp nào ----------
            4 => [
                'title' => 'Speaking Mock Test - Part 1 & 3',
                'description' => 'Đề thi thử Speaking, học viên ghi âm trực tiếp hoặc tải tệp lên.',
                'user_id' => 10,
                'passages' => [
                    [1, 'Part 1', 'Hometown', null, [
                        $speaking('Where is your hometown? What do you like most about it?', 60),
                    ]],
                    [2, 'Part 3', 'Tourism', null, [
                        $speaking('How does tourism affect local communities in your country?', 90),
                    ]],
                ],
            ],
        ];

        foreach ($bank as $assignmentId => $exam) {
            DB::table('assignments')->insert([
                'id' => $assignmentId, 'title' => $exam['title'], 'description' => $exam['description'],
                'file_path' => null, 'user_id' => $exam['user_id'],
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $number = 1;
            foreach ($exam['passages'] as [$order, $section, $title, $content, $questions]) {
                $firstType = $questions[0]['type'];
                $skillId = match (true) {
                    $firstType === 'writing' => 3,
                    $firstType === 'speaking' => 4,
                    str_starts_with($section, 'Passage') => 2,
                    default => 1,
                };

                $passageId = DB::table('passages')->insertGetId([
                    'order_number' => $order, 'section' => $section, 'title' => $title,
                    'content' => $content, 'file_path' => null,
                    'assignment_id' => $assignmentId, 'skill_id' => $skillId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                foreach ($questions as $q) {
                    $questionId = DB::table('questions')->insertGetId([
                        'passage_id' => $passageId, 'question_number' => $number++,
                        'question_type' => $q['type'], 'question_text' => $q['text'],
                        'points' => 1.00, 'max_recording_time' => $q['max'] ?? null,
                        'assignment_id' => $assignmentId, 'skill_id' => $skillId,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);

                    $info = ['id' => $questionId, 'skill' => $skillId, 'type' => $q['type'], 'points' => 1.0, 'options' => [], 'keywords' => []];

                    foreach ($q['options'] ?? [] as $letter => $content) {
                        $info['options'][$letter] = [
                            'id' => DB::table('question_options')->insertGetId([
                                'option_letter' => $letter, 'option_content' => $content,
                                'is_correct' => $letter === $q['correct'], 'question_id' => $questionId,
                                'created_at' => now(), 'updated_at' => now(),
                            ]),
                            'correct' => $letter === $q['correct'],
                        ];
                    }
                    foreach ($q['keywords'] ?? [] as $order2 => $keyword) {
                        DB::table('question_keywords')->insert([
                            'blank_order' => $order2, 'correct_keyword' => $keyword, 'question_id' => $questionId,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                        $info['keywords'][$order2] = $keyword;
                    }

                    $this->questionsOf[$assignmentId][] = $info;
                }
            }
        }
    }

    // =====================================================================
    // 11. GIAO BÀI, BÀI NỘP, ĐỦ/THIẾU BÀI, GIA HẠN, PHẢN HỒI
    // =====================================================================
    private function seedDistributionsAndSubmissions(): void
    {
        // Lượt giao bài: [id, lớp, buổi, đề, loại bài, mở (giờ so với bây giờ), đóng, số lượt, trạng thái, người giao]
        $plans = [
            // Lớp 1 (đã kết thúc)
            [1, 1, 3, 1, 1, null, null, 1, 'Đã đóng', 2],
            [2, 1, 8, 2, 2, null, null, 2, 'Đã đóng', 2],
            // Lớp 2 (đã kết thúc)
            [3, 2, 5, 2, 1, null, null, 2, 'Đã đóng', 9],
            [4, 2, 11, 3, 1, null, null, 1, 'Đã đóng', 9],
            // Lớp 3 (đang diễn ra)
            [5, 3, 5, 1, 1, -21 * 24, -16 * 24, 1, 'Đã đóng', 2],   // đã đóng, đã chấm
            [6, 3, 12, 2, 2, -7 * 24, -7 * 24 + 2, 2, 'Đã đóng', 2], // bài trên lớp 2 tiếng
            [7, 3, 14, 1, 1, -2 * 24, 5 * 24, 2, 'Đang mở', 2],      // đang mở: học viên vào làm bài demo
            [8, 3, -2, 3, 1, 3 * 24, 10 * 24, 1, 'Chưa mở', 2],      // chưa mở
            // Lớp 4 (đang diễn ra)
            [9, 4, 2, 2, 1, -1 * 24, 6 * 24, 2, 'Đang mở', 10],
            [10, 4, -2, 3, 1, 4 * 24, 9 * 24, 1, 'Chưa mở', 10],
        ];

        $dist = [];
        foreach ($plans as [$id, $classId, $sessionIdx, $assignmentId, $type, $openH, $closeH, $attempts, $status, $by]) {
            $session = $this->session($classId, $sessionIdx);
            // Lớp đã kết thúc: mở lúc 20h ngày học, hạn nộp 5 ngày sau
            $open = $openH === null ? $session['date']->copy()->setTime(20, 0) : $this->now->copy()->addHours($openH)->startOfHour();
            $close = $closeH === null ? $open->copy()->addDays(5) : $this->now->copy()->addHours($closeH)->startOfHour();

            DB::table('assignment_distributions')->insert([
                'id' => $id, 'duration_minutes' => $assignmentId === 2 ? 40 : 90,
                'open_time' => $open, 'close_time' => $close, 'max_attempts' => $attempts,
                'status' => $status, 'lesson_session_id' => $session['id'],
                'assignment_id' => $assignmentId, 'assignment_type_id' => $type, 'user_id' => $by,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $dist[$id] = ['assignment' => $assignmentId, 'open' => $open, 'close' => $close, 'teacher' => $by];
        }

        // Bài nộp: [lượt giao, học viên, số câu tự động làm sai, điểm Writing, điểm Speaking, trạng thái]
        // trạng thái 'graded' = đã chấm; 'submitted' = chờ giảng viên chấm
        $subs = [
            // Lớp 1 — 14 không nộp lượt 1 => Thiếu bài
            [1, 4, 1, 5.5, 6.0, 'graded'], [1, 6, 2, 5.0, 5.5, 'graded'], [1, 13, 4, 4.5, 4.5, 'graded'], [1, 15, 2, 5.0, 5.0, 'graded'],
            [2, 4, 0, null, null, 'graded'], [2, 6, 1, null, null, 'graded'], [2, 13, 3, null, null, 'graded'],
            [2, 14, 1, null, null, 'graded'], [2, 15, 2, null, null, 'graded'],
            // Lớp 2
            [3, 5, 0, null, null, 'graded'], [3, 7, 1, null, null, 'graded'], [3, 16, 3, null, null, 'graded'], [3, 17, 1, null, null, 'graded'],
            [4, 5, 0, 6.5, null, 'graded'], [4, 7, 0, 6.0, null, 'graded'], [4, 16, 0, 5.0, null, 'graded'], [4, 17, 0, 6.0, null, 'graded'],
            // Lớp 3 — lượt 5: 8 không nộp (gia hạn bị từ chối) => Thiếu bài; 6 đang bảo lưu nên không xét
            [5, 4, 1, 6.5, 6.5, 'graded'], [5, 5, 2, 6.0, 6.5, 'graded'], [5, 7, 1, 6.5, 7.0, 'graded'],
            [5, 18, 3, 5.5, 6.0, 'graded'], [5, 20, 4, 5.0, 5.5, 'graded'],
            // lượt 6 (bài trên lớp, tự chấm) — 20 vắng hôm đó => Thiếu bài
            [6, 4, 0, null, null, 'graded'], [6, 5, 1, null, null, 'graded'], [6, 6, 2, null, null, 'graded'],
            [6, 7, 1, null, null, 'graded'], [6, 8, 2, null, null, 'graded'],
            // lượt 7 (đang mở) — 5 đã được chấm, 7 & 20 đang chờ chấm; 4, 6, 8 chưa làm (để demo làm bài)
            [7, 5, 1, 6.5, 7.0, 'graded'], [7, 7, 2, null, null, 'submitted'], [7, 20, 3, null, null, 'submitted'],
            // Lớp 4
            [9, 21, 1, null, null, 'graded'], [9, 22, 2, null, null, 'graded'],
        ];

        $attemptOf = [];
        foreach ($subs as [$distId, $userId, $wrong, $w, $s, $status]) {
            $attemptOf[$distId][$userId] = ($attemptOf[$distId][$userId] ?? 0) + 1;
            $submittedAt = $dist[$distId]['open']->copy()->addHours(2 + ($userId % 20));
            if ($submittedAt->gt($dist[$distId]['close'])) {
                $submittedAt = $dist[$distId]['close']->copy()->subMinutes(30 + $userId);
            }
            if ($submittedAt->gt($this->now)) {
                $submittedAt = $this->now->copy()->subHours(1 + $userId % 5);
            }

            $this->createSubmission($distId, $dist[$distId], $userId, $wrong, $w, $s, $status, $attemptOf[$distId][$userId], $submittedAt);
        }

        // ---- Đủ / Thiếu bài cho các lượt đã hết hạn ----
        $statuses = [
            1 => [4 => 'Đủ bài', 6 => 'Đủ bài', 13 => 'Đủ bài', 14 => 'Thiếu bài', 15 => 'Đủ bài'],
            2 => [4 => 'Đủ bài', 6 => 'Đủ bài', 13 => 'Đủ bài', 14 => 'Đủ bài', 15 => 'Đủ bài'],
            3 => [5 => 'Đủ bài', 7 => 'Đủ bài', 16 => 'Đủ bài', 17 => 'Đủ bài'],
            4 => [5 => 'Đủ bài', 7 => 'Đủ bài', 16 => 'Đủ bài', 17 => 'Đủ bài'],
            5 => [4 => 'Đủ bài', 5 => 'Đủ bài', 7 => 'Đủ bài', 8 => 'Thiếu bài', 18 => 'Đủ bài', 20 => 'Đủ bài'],
            6 => [4 => 'Đủ bài', 5 => 'Đủ bài', 6 => 'Đủ bài', 7 => 'Đủ bài', 8 => 'Đủ bài', 20 => 'Thiếu bài'],
        ];
        foreach ($statuses as $distId => $rows) {
            foreach ($rows as $userId => $status) {
                DB::table('submission_statuses')->insert([
                    'assignment_distribution_id' => $distId, 'user_id' => $userId, 'status' => $status,
                    'evaluated_at' => $dist[$distId]['close']->copy()->addMinutes(15),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // ---- Yêu cầu gia hạn ----
        DB::table('assignment_extensions')->insert([
            [   // Lớp 3 - lượt 5: Lại Thùy Linh xin gia hạn, bị từ chối => Thiếu bài
                'reason' => 'Em bị ốm nên không kịp hoàn thành bài đúng hạn.', 'evidence_path' => null,
                'requested_at' => $dist[5]['close']->copy()->subDay(), 'desired_deadline' => $dist[5]['close']->copy()->addDays(3),
                'approved_deadline' => null, 'status' => 'Từ chối', 'reject_reason' => 'Không có minh chứng đi kèm.',
                'processed_at' => $dist[5]['close']->copy()->subHours(12),
                'assignment_distribution_id' => 5, 'user_id' => 8, 'approver_id' => 2,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [   // Lớp 2 - lượt 4: đã duyệt gia hạn
                'reason' => 'Em đi thi học sinh giỏi cấp thành phố.', 'evidence_path' => null,
                'requested_at' => $dist[4]['close']->copy()->subDays(2), 'desired_deadline' => $dist[4]['close']->copy()->addDays(2),
                'approved_deadline' => $dist[4]['close']->copy()->addDays(2), 'status' => 'Đã duyệt', 'reject_reason' => null,
                'processed_at' => $dist[4]['close']->copy()->subDay(),
                'assignment_distribution_id' => 4, 'user_id' => 16, 'approver_id' => 9,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [   // Lớp 3 - lượt 7 (đang mở): Mai Loan xin gia hạn, đang chờ giảng viên duyệt
                'reason' => 'Em có lịch thi giữa kỳ ở trường trùng hạn nộp, xin thầy gia hạn thêm 3 ngày ạ.', 'evidence_path' => null,
                'requested_at' => $this->now->copy()->subHours(5), 'desired_deadline' => $dist[7]['close']->copy()->addDays(3),
                'approved_deadline' => null, 'status' => 'Chờ duyệt', 'reject_reason' => null, 'processed_at' => null,
                'assignment_distribution_id' => 7, 'user_id' => 6, 'approver_id' => null,
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);
    }

    /** Tạo 1 bài nộp kèm câu trả lời chi tiết; $wrong = số câu tự động chấm làm sai (tính từ cuối đề lên) */
    private function createSubmission(int $distId, array $dist, int $userId, int $wrong, ?float $w, ?float $s, string $status, int $attempt, Carbon $at): void
    {
        $questions = $this->questionsOf[$dist['assignment']];
        $auto = array_values(array_filter($questions, fn ($q) => ! in_array($q['type'], ['writing', 'speaking'], true)));

        // Câu sai lấy xen kẽ từ cuối phần Reading và Listening để điểm 2 kỹ năng không chênh lệch quá
        $bySkill = [1 => [], 2 => []];
        foreach (array_reverse($auto) as $q) {
            $bySkill[$q['skill']][] = $q['id'];
        }
        $wrongIds = [];
        for ($i = 0; count($wrongIds) < min($wrong, count($auto)); $i++) {
            foreach ([2, 1] as $skill) {
                if (isset($bySkill[$skill][$i]) && count($wrongIds) < $wrong) {
                    $wrongIds[] = $bySkill[$skill][$i];
                }
            }
        }
        $graded = $status === 'graded';

        $submissionId = DB::table('submissions')->insertGetId([
            'submission_time' => $at, 'submit_method' => 'Học viên nộp',
            'attempt_number' => $attempt, 'status' => $status,
            'user_id' => $userId, 'assignment_distribution_id' => $distId,
            'created_at' => $at, 'updated_at' => $at,
        ]);

        $earned = [1 => 0.0, 2 => 0.0];
        $total = [1 => 0.0, 2 => 0.0];
        $hasW = $hasS = false;

        foreach ($questions as $q) {
            $isWrong = in_array($q['id'], $wrongIds, true);

            if ($q['type'] === 'trac_nghiem' || $q['type'] === 'dung_sai') {
                $chosen = null;
                foreach ($q['options'] as $opt) {
                    if ($opt['correct'] !== $isWrong) {
                        $chosen = $opt['id'];
                        break;
                    }
                }
                DB::table('answers_multiple_choice')->insert([
                    'is_auto_correct' => ! $isWrong, 'submission_id' => $submissionId,
                    'question_id' => $q['id'], 'question_option_id' => $chosen,
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            } elseif ($q['type'] === 'dien_tu') {
                $answerId = DB::table('answers_fill_blank')->insertGetId([
                    'submission_id' => $submissionId, 'question_id' => $q['id'],
                    'created_at' => $at, 'updated_at' => $at,
                ]);
                foreach ($q['keywords'] as $order => $keyword) {
                    $wrongThis = $isWrong && $order === array_key_last($q['keywords']);
                    DB::table('answer_fill_blank_details')->insert([
                        'blank_order' => $order, 'student_input' => $wrongThis ? 'unknown' : strtolower($keyword),
                        'is_correct' => ! $wrongThis, 'answer_fill_blank_id' => $answerId,
                        'created_at' => $at, 'updated_at' => $at,
                    ]);
                }
            } elseif ($q['type'] === 'writing') {
                $hasW = true;
                $essay = 'In recent years, this issue has attracted a great deal of public attention. '
                    .'On the one hand, supporters argue that it brings clear benefits to individuals and society. '
                    .'On the other hand, opponents believe the drawbacks should not be ignored. '
                    .'In my opinion, a balanced approach is the most sensible solution, because it allows people to enjoy the advantages while limiting the risks. '
                    .'For example, schools and families can work together to set reasonable rules. In conclusion, although there are some disadvantages, I believe the positive effects outweigh the negative ones.';
                DB::table('answers_writing')->insert([
                    'essay_content' => $essay, 'word_count' => str_word_count($essay),
                    'teacher_score' => $graded ? $w : null,
                    'submission_id' => $submissionId, 'question_id' => $q['id'],
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            } elseif ($q['type'] === 'speaking') {
                $hasS = true;
                DB::table('answers_speaking')->insert([
                    'audio_file_path' => $this->speakingDemoPath, 'duration_seconds' => 95,
                    'teacher_score' => $graded ? $s : null,
                    'submission_id' => $submissionId, 'question_id' => $q['id'],
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            }

            if (isset($earned[$q['skill']])) {
                $total[$q['skill']] += $q['points'];
                $earned[$q['skill']] += $isWrong ? 0 : $q['points'];
            }
        }

        $l = IeltsScoreService::calculateSkillBandByPoints($earned[1], $total[1]);
        $r = IeltsScoreService::calculateSkillBandByPoints($earned[2], $total[2]);
        $wGrade = $hasW && $graded ? $w : null;
        $sGrade = $hasS && $graded ? $s : null;

        DB::table('submissions')->where('id', $submissionId)->update([
            'listening_grade' => $l, 'reading_grade' => $r,
            'writing_grade' => $wGrade, 'speaking_grade' => $sGrade,
            'total_grade' => $graded ? IeltsScoreService::calculateOverall([$l, $r, $wGrade, $sGrade]) : null,
            'teacher_comment' => $graded && ($hasW || $hasS)
                ? 'Bài làm khá tốt. Cần mở rộng từ vựng học thuật và chú ý ngữ điệu khi nói.'
                : null,
        ]);

        // Phản hồi + lịch sử chấm cho bài có Writing đã chấm
        if ($graded && $hasW) {
            DB::table('feedbacks')->insert([
                'content' => 'Bài viết có bố cục rõ ràng, lần sau em chú ý dùng thêm câu phức và liên từ học thuật nhé.',
                'user_id' => $dist['teacher'], 'submission_id' => $submissionId, 'is_read' => $userId % 2 === 0,
                'created_at' => $at->copy()->addDay(), 'updated_at' => $at->copy()->addDay(),
            ]);
        }
    }

    // =====================================================================
    // 12. KẾT QUẢ HỌC TẬP (GIỮA KHÓA / CUỐI KHÓA / TỔNG KẾT)
    // =====================================================================
    private function seedLearningResults(): void
    {
        $classEnd = fn ($classId) => DB::table('course_classes')->where('id', $classId)->value('end_date');

        // Lớp đã kết thúc: [lớp, học viên, GK (L,R,W,S), CK (L,R,W,S), buổi nghỉ, thiếu bài, trợ lý duyệt]
        $ended = [
            [1, 4, [5.0, 5.5, 5.0, 5.5], [5.5, 6.0, 5.5, 5.5], 0, 0, 3],
            [1, 6, [4.5, 5.0, 4.5, 5.0], [5.0, 5.5, 5.0, 5.0], 0, 0, 3],
            [1, 13, [4.0, 4.0, 4.0, 4.5], [4.5, 4.5, 4.0, 4.5], 2, 0, 3],
            [1, 14, [5.0, 5.0, 5.0, 5.0], [5.5, 5.5, 5.0, 5.5], 5, 1, 3],
            [1, 15, [4.5, 5.0, 5.0, 5.0], [5.0, 5.0, 5.0, 5.0], 0, 0, 3],
            [2, 5, [6.0, 6.5, 6.0, 6.0], [6.5, 7.0, 6.0, 6.5], 0, 0, 11],
            [2, 7, [5.5, 6.0, 5.5, 6.0], [6.0, 6.5, 6.0, 6.0], 1, 0, 11],
            [2, 16, [5.0, 5.0, 5.0, 5.0], [5.5, 5.5, 5.0, 5.5], 3, 0, 11],
            [2, 17, [5.5, 6.0, 5.5, 6.0], [6.0, 6.0, 6.0, 6.0], 0, 0, 11],
        ];
        $targets = [1 => 5.0, 2 => 6.0];

        foreach ($ended as [$classId, $userId, $gk, $ck, $absent, $missing, $approver]) {
            $final = IeltsScoreService::calculateOverall($ck);
            DB::table('learning_results')->insert([
                'user_id' => $userId, 'course_class_id' => $classId,
                'gk_listening' => $gk[0], 'gk_reading' => $gk[1], 'gk_writing' => $gk[2], 'gk_speaking' => $gk[3],
                'midterm_grade' => IeltsScoreService::calculateOverall($gk),
                'ck_listening' => $ck[0], 'ck_reading' => $ck[1], 'ck_writing' => $ck[2], 'ck_speaking' => $ck[3],
                'final_grade' => $final,
                'total_absent' => $absent, 'total_missing' => $missing,
                'guarantee_status' => ($absent >= 5 || $missing >= 9)
                    ? 'Không được đảm bảo chất lượng đầu ra' : 'Được đảm bảo chất lượng đầu ra',
                'outcome' => $final >= $targets[$classId] ? 'Đạt' : 'Không đạt',
                'approval_status' => 'Đã duyệt', 'approved_date' => $classEnd($classId), 'approver_id' => $approver,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Lớp 3 đang diễn ra: đã nhập điểm GIỮA KHÓA, chưa có cuối khóa
        $midterm = [
            4 => [6.0, 6.5, 6.0, 6.5], 5 => [6.5, 6.5, 6.0, 6.0], 7 => [6.0, 6.0, 5.5, 6.5],
            8 => [5.5, 6.0, 5.5, 6.0], 20 => [5.0, 5.5, 5.0, 5.5],
        ];
        foreach ($midterm as $userId => $gk) {
            DB::table('learning_results')->insert([
                'user_id' => $userId, 'course_class_id' => 3,
                'gk_listening' => $gk[0], 'gk_reading' => $gk[1], 'gk_writing' => $gk[2], 'gk_speaking' => $gk[3],
                'midterm_grade' => IeltsScoreService::calculateOverall($gk),
                'approval_status' => 'Chờ',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    // =====================================================================
    // 13. THÔNG BÁO
    // =====================================================================
    private function seedNotifications(): void
    {
        $notify = function (string $title, string $content, int $sender, array $recipients, ?string $type = null, ?array $meta = null, int $daysAgo = 0) {
            $at = $this->now->copy()->subDays($daysAgo);
            $id = DB::table('notifications')->insertGetId([
                'title' => $title, 'content' => $content, 'type' => $type,
                'meta' => $meta ? json_encode($meta) : null, 'sent_at' => $at, 'sender_id' => $sender,
                'created_at' => $at, 'updated_at' => $at,
            ]);
            foreach ($recipients as $userId => $isRead) {
                DB::table('notification_recipients')->insert([
                    'notification_id' => $id, 'user_id' => $userId, 'is_read' => $isRead,
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            }
        };

        $notify('Chào mừng đến với lớp IELTS Chuyên Sâu 6.5+ - K1!',
            'Hệ thống đã thêm bạn vào lớp IELTS Chuyên Sâu 6.5+ - K1. Hãy kiểm tra lịch học nhé.',
            1, [4 => true, 5 => true, 6 => true, 7 => false, 8 => false, 20 => true], null, ['class_id' => 3], 36);

        $notify('Cảnh báo vắng học mức 1 - IELTS Chuyên Sâu 6.5+ - K1',
            'Bạn đã vắng 3 buổi học. Nếu vắng từ 5 buổi trở lên bạn sẽ không được đảm bảo chất lượng đầu ra.',
            3, [20 => false], 'attendance_warning_level_1', ['class_id' => 3], 4);

        $notify('Bài tập mới: IELTS Mini Test 01',
            'Giảng viên đã giao bài "IELTS Mini Test 01 - Đề tổng hợp 4 kỹ năng". Hạn nộp sau 7 ngày.',
            2, [4 => false, 5 => true, 6 => false, 7 => true, 8 => false, 20 => true], null, ['class_id' => 3], 2);

        $notify('Lịch học bổ sung tuần này',
            'Lớp IELTS Trung Cấp 6.0 - K2 có thêm buổi chữa đề vào cuối tuần, các bạn chú ý tham gia.',
            11, [8 => false, 21 => false, 22 => true, 23 => false], null, ['class_id' => 4], 1);

        $notify('Kết quả tổng kết khóa học',
            'Lớp IELTS Nền Tảng 5.0 - K1: Đạt. Được đảm bảo chất lượng đầu ra.',
            3, [4 => true, 6 => true], 'summary', ['class_id' => 1], 70);
    }

    // =====================================================================
    // Tiện ích tạo file mẫu
    // =====================================================================
    private function tinyPdf(string $title): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '', \Illuminate\Support\Str::ascii($title));
        $stream = "BT /F1 18 Tf 60 760 Td ({$text}) Tj ET\nBT /F1 12 Tf 60 730 Td (Tai lieu mau - IELTS Arena LMS) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private function silentWav(int $seconds = 1, int $rate = 8000): string
    {
        $data = str_repeat("\x80", $seconds * $rate);

        return 'RIFF'.pack('V', 36 + strlen($data)).'WAVE'
            .'fmt '.pack('VvvVVvv', 16, 1, 1, $rate, $rate, 1, 8)
            .'data'.pack('V', strlen($data)).$data;
    }
}
