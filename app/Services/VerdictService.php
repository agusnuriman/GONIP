<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\PassingGrade;

/**
 * Verdict terhadap ambang batas tahun berjalan: komponen yang disyaratkan
 * harus lolos TANPA kompensasi antar bagian, lalu kumulatif >= total_min.
 * Tidak ada baris regulasi → 'na'.
 */
class VerdictService
{
    public static function assess(Grade $g): string
    {
        $pg = self::thresholdFor($g);

        if (! $pg) {
            return 'na';
        }

        $components = [
            'twk_min' => $g->twk_raw,
            'tiu_min' => $g->tiu_raw,
            'tkp_min' => $g->tkp_raw,
        ];
        foreach ($components as $minField => $score) {
            $min = $pg->{$minField};
            if ($min !== null && $score < $min) {
                return 'fail';
            }
        }

        return ($g->total_raw ?? 0) >= $pg->total_min ? 'pass' : 'fail';
    }

    public static function thresholdFor(Grade $g): ?PassingGrade
    {
        $active = $g->examGroup?->activePassingGrade;
        $year = $active?->year ?? (int) now()->format('Y');

        // paket terikat baris ambang spesifik → pakai track baris itu (mis. cum laude)
        if ($active) {
            return PassingGrade::forYear($year, $active->track);
        }

        return PassingGrade::forYear($year);
    }

    /**
     * Ambang yang boleh ditampilkan untuk hasil ini, dipakai layar hasil dan PDF.
     *
     * Snapshot adalah satu-satunya catatan tentang angka yang berlaku saat grading. Untuk
     * grade tanpa snapshot (pra fitur snapshot), hanya hasil yang memang dinilai terhadap
     * sebuah ambang boleh membaca baris hidup: hasil 'na' tidak pernah punya ambang, jadi
     * angka yang dibuat setelah ujian tidak boleh menempel pada sejarah peserta.
     */
    public static function displayThreshold(Grade $g): ?object
    {
        if ($g->threshold_snapshot) {
            return (object) $g->threshold_snapshot;
        }

        if (in_array($g->verdict, ['pass', 'fail'], true)) {
            return self::thresholdFor($g);
        }

        return null;
    }
}
