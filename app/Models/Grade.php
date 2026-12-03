<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'exam_group_id', 'user_id', 'exam_id', 'status', 'started_at', 'deadline_at',
    'tolerance_left', 'current_section', 'sections_done', 'total_raw',
    'twk_raw', 'tiu_raw', 'tkp_raw', 'verdict', 'submitted_at', 'locked_at',
    'threshold_snapshot',
])]
class Grade extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
            'sections_done' => 'array',
            'threshold_snapshot' => 'array',
            'tolerance_left' => 'integer',
            'current_section' => 'integer',
            'total_raw' => 'integer',
            'twk_raw' => 'integer',
            'tiu_raw' => 'integer',
            'tkp_raw' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function examGroup(): BelongsTo
    {
        return $this->belongsTo(ExamGroup::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function gradeAnswers(): HasMany
    {
        return $this->hasMany(GradeAnswer::class);
    }

    public function gradeEvents(): HasMany
    {
        return $this->hasMany(GradeEvent::class);
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    /** Lepas kunci oleh admin (satu-satunya jalur unlock). */
    public function release(): void
    {
        if (! $this->isLocked()) {
            return;
        }
        $this->forceFill(['locked_at' => null])->save();
        GradeEvent::record($this, 'released');
    }
}
