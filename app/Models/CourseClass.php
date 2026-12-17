<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class CourseClass extends Model
{
    use HasFactory;

    protected $table = 'course_classes';

    protected $fillable = [
        'class_code',
        'class_name',
        'start_date',
        'end_date',
        'sessions_per_week',
        'study_days',
        'start_time',
        'end_time',
        'room',
        'description',
        'status',
        'is_hidden',
        'course_id',
    ];

    /** Nhãn các thứ trong tuần theo chuẩn ISO (1 = Thứ 2 ... 7 = Chủ nhật) */
    public const DAY_LABELS = [
        1 => 'Thứ 2',
        2 => 'Thứ 3',
        3 => 'Thứ 4',
        4 => 'Thứ 5',
        5 => 'Thứ 6',
        6 => 'Thứ 7',
        7 => 'Chủ nhật',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
            'sessions_per_week' => 'integer',
            'is_hidden' => 'boolean',
        ];
    }

    /** Danh sách thứ học dạng mảng số [1, 3, 5] */
    public function studyDayList(): array
    {
        if (! $this->study_days) {
            return [];
        }

        $days = array_map('intval', explode(',', (string) $this->study_days));

        return array_values(array_filter($days, fn ($d) => isset(self::DAY_LABELS[$d])));
    }

    /** VD: "Thứ 2, Thứ 4, Thứ 6" */
    public function studyDaysLabel(): ?string
    {
        $days = $this->studyDayList();

        return $days ? implode(', ', array_map(fn ($d) => self::DAY_LABELS[$d], $days)) : null;
    }

    /** VD: "20:00 - 22:00" */
    public function timeSlotLabel(): ?string
    {
        if (! $this->start_time || ! $this->end_time) {
            return null;
        }

        return substr((string) $this->start_time, 0, 5).' - '.substr((string) $this->end_time, 0, 5);
    }

    // 1 Lớp thuộc về 1 Khóa học
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    // Quan hệ gốc: TẤT CẢ user trong lớp
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_user', 'course_class_id', 'user_id')
                    ->withPivot('status', 'reserved_at', 'resumed_at', 're_l', 're_r', 're_w', 're_s', 're_overall')
                    ->withTimestamps();
    }

    // Quan hệ lấy HỌC VIÊN (role_id = 4)
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_user', 'course_class_id', 'user_id')
                    ->withPivot('status', 'reserved_at', 'resumed_at', 're_l', 're_r', 're_w', 're_s', 're_overall')
                    ->where('users.role_id', 4);
    }

    // Quan hệ lấy 1 GIẢNG VIÊN đại diện (role_id = 2) để hiển thị ở table Index
    public function teacher(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_user', 'course_class_id', 'user_id')
                    ->where('users.role_id', 2)
                    ->limit(1);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'course_class_id');
    }

    /**
     * BỔ SUNG: 1 lớp học có nhiều buổi học (LessonSession)
     */
    public function lessonSessions(): HasMany
    {
        return $this->hasMany(LessonSession::class, 'course_class_id');
    }

    /**
     * BỔ SUNG: Lấy tất cả danh sách điểm danh của lớp thông qua các buổi học
     */
    public function attendances(): HasManyThrough
    {
        return $this->hasManyThrough(Attendance::class, LessonSession::class, 'course_class_id', 'lesson_session_id');
    }
}