<?php

namespace App\Console\Commands;

use App\Models\Grade;
use App\Services\ExamAccess;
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
        $cutoff = now()->subSeconds(ExamAccess::GRACE_SECONDS);
        $closed = 0;

        // Ambil id dulu, lalu tutup satu-satu lewat UPDATE bersyarat (closeAsExpired):
        // grade yang selesai di-nilai setelah daftar ini dibaca harus tetap final.
        Grade::where('status', 'in_progress')
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<', $cutoff)
            ->pluck('id')
            ->each(function ($id) use (&$closed) {
                $grade = Grade::find($id);
                if ($grade && ExamAccess::closeAsExpired($grade)) {
                    $closed++;
                }
            });

        $this->info("{$closed} grade ditandai expired.");

        return self::SUCCESS;
    }
}
