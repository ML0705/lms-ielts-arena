<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasFactory;

    protected $table = 'assignments';

    protected $fillable = ['title', 'description', 'file_path', 'user_id'];

    public function passages(): HasMany
    {
        return $this->hasMany(Passage::class)->orderBy('order_number');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Một đề thi chứa nhiều câu hỏi (Sắp xếp theo thứ tự câu số)
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'assignment_id')->orderBy('question_number', 'asc');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(AssignmentDistribution::class, 'assignment_id');
    }
}