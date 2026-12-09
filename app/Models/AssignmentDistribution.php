<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentDistribution extends Model
{
    use HasFactory;

    public const STATUS_NOT_OPEN = 'Chưa mở';
    public const STATUS_OPEN = 'Đang mở';
    public const STATUS_CLOSED = 'Đã đóng';

    protected $table = 'assignment_distributions';

    protected $fillable = [
        'duration_minutes',
        'open_time',
        'close_time',
        'max_attempts',
        'status',
        'lesson_session_id',
        'assignment_id',
        'assignment_type_id',
        'user_id',
    ];

    protected $casts = [
        'open_time' => 'datetime',
        'close_time' => 'datetime',
        'duration_minutes' => 'integer',
        'max_attempts' => 'integer',
    ];

    /**
     * Quan hệ ngược về Buổi học (LessonSession)
     */
    public function lessonSession(): BelongsTo
    {
        return $this->belongsTo(LessonSession::class, 'lesson_session_id');
    }

    /**
     * Quan hệ ngược về kho Bài tập gốc (Assignment)
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AssignmentType::class, 'assignment_type_id');
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(AssignmentExtension::class, 'assignment_distribution_id');
    }

    /**
     * Quan hệ về Giáo viên thực hiện giao bài
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'assignment_distribution_id');
    }

    public function isUnlimitedAttempts(): bool
    {
        return (int) $this->max_attempts <= 0;
    }

    public function effectiveStatus(): string
    {
        if ($this->close_time && now()->gt($this->close_time)) {
            return self::STATUS_CLOSED;
        }

        if ($this->open_time && now()->lt($this->open_time)) {
            return self::STATUS_NOT_OPEN;
        }

        if ($this->status === self::STATUS_NOT_OPEN && $this->open_time && now()->gte($this->open_time)) {
            return self::STATUS_OPEN;
        }

        return $this->status ?: self::STATUS_OPEN;
    }
}