<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['exam_group_id', 'lesson_category_id', 'section_no', 'title', 'questions_count', 'seconds_per_question'])]
class Exam extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'section_no' => 'integer',
            'questions_count' => 'integer',
            'seconds_per_question' => 'integer',
        ];
    }

    public function examGroup(): BelongsTo
    {
        return $this->belongsTo(ExamGroup::class);
    }

    public function lessonCategory(): BelongsTo
    {
        return $this->belongsTo(LessonCategory::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
