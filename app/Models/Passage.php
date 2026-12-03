<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// [M3 - Người 3] Đoạn văn (bài đọc / audio / đề chung) của một bài tập; có nhiều câu hỏi (2.1.10)
class Passage extends Model
{
    protected $fillable = ['order_number', 'section', 'title', 'content', 'file_path', 'assignment_id', 'skill_id'];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('question_number');
    }
}
