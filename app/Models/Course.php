<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = [
        'name',
        'description',
        'output_target',
        'target_listening',
        'target_reading',
        'target_writing',
        'target_speaking',
        'duration',
        'is_hidden',
    ];

    protected function casts(): array
    {
        return [
            'is_hidden' => 'boolean',
            'target_listening' => 'float',
            'target_reading' => 'float',
            'target_writing' => 'float',
            'target_speaking' => 'float',
            'output_overall' => 'float',
        ];
    }

    public function courseClasses(): HasMany
    {
        return $this->hasMany(CourseClass::class, 'course_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }

    public function scopeHidden(Builder $query): Builder
    {
        return $query->where('is_hidden', true);
    }
}
