<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// [M4 - Người 4] Tình trạng nộp bài: Đủ bài / Thiếu bài của 1 học viên với 1 lượt giao bài (2.1.13)
class SubmissionStatus extends Model
{
    public const ENOUGH = 'Đủ bài';
    public const MISSING = 'Thiếu bài';

    protected $fillable = ['assignment_distribution_id', 'user_id', 'status', 'evaluated_at'];

    protected function casts(): array
    {
        return ['evaluated_at' => 'datetime'];
    }
}
