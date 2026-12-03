<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'exam_id', 'lesson_category_id', 'materi', 'indikator', 'tingkat', 'tahun_acuan',
    'status', 'type', 'stem', 'options', 'key', 'explanation', 'media_path', 'created_by',
])]
class Question extends Model
{
    /** @use SoftDeletes */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'tahun_acuan' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function lessonCategory(): BelongsTo
    {
        return $this->belongsTo(LessonCategory::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Paket ujian induk soal ini, lewat seksi (exam). Soal -> exam -> exam_group.
     */
    public function getExamGroupAttribute(): ?ExamGroup
    {
        return $this->exam?->examGroup;
    }
}
