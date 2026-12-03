<?php

namespace App\Console\Commands;

use App\Models\Grade;
use App\Models\GradeEvent;
use Illuminate\Console\Command;

/**
 * Grade in_progress yang lewat deadline + grace 90s (client sempat submit
 * sendiri, Review Focus #6) → expired. Jalankan per menit via scheduler.
 */
class ExpireGrades extends Command
{
    protected $signature = 'grades:expire';

    protected $description = 'Tandai grade in_progress yang lewat grace period sebagai expired';

    public function handle(): int
    {
        $cutoff = now()->subSeconds(90);

        Grade::where('status', 'in_progress')
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<', $cutoff)
            ->each(function (Grade $grade) {
                $grade->forceFill(['status' => 'expired'])->save();
                GradeEvent::record($grade, 'expired', ['deadline_at' => $grade->deadline_at->toIso8601String()]);
            });

        return self::SUCCESS;
    }
}
