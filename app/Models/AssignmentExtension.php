<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// [M3 - Người 3] Yêu cầu gia hạn nộp bài của một học viên cho một lượt giao bài (2.1.18)
class AssignmentExtension extends Model
{
    public const PENDING = 'Chờ duyệt';
    public const APPROVED = 'Đã duyệt';
    public const REJECTED = 'Từ chối';

    protected $fillable = [
        'reason', 'evidence_path', 'requested_at', 'desired_deadline', 'approved_deadline', 'status',
        'reject_reason', 'processed_at', 'assignment_distribution_id', 'user_id', 'approver_id',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'desired_deadline' => 'datetime',
            'approved_deadline' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(AssignmentDistribution::class, 'assignment_distribution_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
