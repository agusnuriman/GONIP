<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['year', 'track', 'twk_min', 'tiu_min', 'tkp_min', 'total_min', 'source_rule'])]
class PassingGrade extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'twk_min' => 'integer',
            'tiu_min' => 'integer',
            'tkp_min' => 'integer',
            'total_min' => 'integer',
        ];
    }

    /**
     * Ambang batas untuk tahun tertentu (default track umum).
     */
    public static function forYear(int $year, string $track = 'umum'): ?self
    {
        return static::query()->where('year', $year)->where('track', $track)->first();
    }
}
