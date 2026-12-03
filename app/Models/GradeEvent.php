<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['grade_id', 'event', 'meta', 'created_at'])]
class GradeEvent extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public static function record(Grade $grade, string $event, array $meta = []): self
    {
        return self::create([
            'grade_id' => $grade->id,
            'event' => $event,
            'meta' => $meta === [] ? null : $meta,
            'created_at' => now(),
        ]);
    }
}
