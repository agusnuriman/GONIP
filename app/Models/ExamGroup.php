<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'lesson_category_id', 'duration_minutes', 'tolerance_max', 'shop_visible', 'starts_at', 'ends_at', 'active_passing_grade_id'])]
class ExamGroup extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'tolerance_max' => 'integer',
            'shop_visible' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function lessonCategory(): BelongsTo
    {
        return $this->belongsTo(LessonCategory::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function activePassingGrade(): BelongsTo
    {
        return $this->belongsTo(PassingGrade::class, 'active_passing_grade_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'exam_group_users')
            ->withPivot(['source', 'expires_at'])
            ->withTimestamps();
    }
}
