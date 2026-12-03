<?php

namespace Database\Seeders;

use App\Models\PassingGrade;
use Illuminate\Database\Seeder;

/**
 * Ambang batas SKD CPNS 2026 — KepmenPANRB No. 674/2026, Lampiran II (20 Nov 2026).
 * Sumber: salinan resmi BKN/KemenPAN-RS. Angka verbatim; update tiap tahun = tambah baris tahun baru.
 */
class PassingGradesTableSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            // track, twk_min, tiu_min, tkp_min, total_min, source_rule
            ['umum', 65, 80, 166, 311, 'KepmenPANRB 674/2026 — pelamar umum'],
            ['cumlaude', null, 85, null, 311, 'KepmenPANRB 674/2026 — cum laude: TIU 85 + kumulatif 311, tanpa ambang TWK/TKP'],
            ['diaspora', null, 85, null, 311, 'KepmenPANRB 674/2026 — diaspora: TIU 85 + kumulatif 311'],
            ['disabilitas', null, 60, null, 286, 'KepmenPANRB 674/2026 — disabilitas: TIU 60 + kumulatif 286'],
            ['papua', null, 60, null, 286, 'KepmenPANRB 674/2026 — putra-putri Papua: TIU 60 + kumulatif 286'],
            ['atlet', null, null, null, 0, 'KepmenPANRB 674/2026 — olahragawan: tanpa ambang tetap, peringkat terendah kelompok sendiri yang jadi batas'],
        ];

        foreach ($rows as [$track, $twk, $tiu, $tkp, $total, $rule]) {
            PassingGrade::query()->updateOrCreate(
                ['year' => 2026, 'track' => $track],
                ['twk_min' => $twk, 'tiu_min' => $tiu, 'tkp_min' => $tkp, 'total_min' => $total, 'source_rule' => $rule],
            );
        }
    }
}
