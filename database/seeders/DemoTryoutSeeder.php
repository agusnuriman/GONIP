<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\ExamGroupUser;
use App\Models\LessonCategory;
use App\Models\PassingGrade;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Konten demo M1: satu paket "SIMULASI SKD DEMO" (TWK/TIU/TKP, 10 soal
 * placeholder per seksi), ambang demo terikat paket, dan satu user owner
 * terverifikasi dengan akses seed. Soal sintetis — bank asli masuk lewat
 * import CSV (fase 0), bukan seeder ini.
 *
 * Catatan: ambang demo pakai track 'demo' (5/5/25/35) supaya achievable untuk
 * sesi "semua benar" dengan 10 soal per seksi TANPA menimpa baris resmi
 * KepmenPANRB 674/2026 (track 'umum' — 65/80/166/311 tidak mungkin tercapai
 * di 30 soal placeholder). Paket mengikat baris ini via active_passing_grade_id.
 */
class DemoTryoutSeeder extends Seeder
{
    private const SECTIONS = [
        ['TWK', 10],
        ['TIU', 10],
        ['TKP', 10],
    ];

    public function run(): void
    {
        $pg = PassingGrade::updateOrCreate(
            ['year' => 2026, 'track' => 'demo'],
            [
                'twk_min' => 5, 'tiu_min' => 5, 'tkp_min' => 25, 'total_min' => 35,
                'source_rule' => 'Ambang demo GONIP — bukan regulasi, hanya untuk paket SIMULASI SKD DEMO',
            ],
        );

        $group = ExamGroup::updateOrCreate(
            ['name' => 'SIMULASI SKD DEMO'],
            [
                'duration_minutes' => 90,
                'tolerance_max' => 5,
                'shop_visible' => true,
                'active_passing_grade_id' => $pg->id,
            ],
        );

        foreach (self::SECTIONS as $i => [$catName, $count]) {
            $cat = LessonCategory::firstOrCreate(['name' => $catName], ['code' => $catName]);
            $exam = Exam::updateOrCreate(
                ['exam_group_id' => $group->id, 'section_no' => $i + 1],
                [
                    'lesson_category_id' => $cat->id,
                    'title' => "Seksi $catName (Demo)",
                    'questions_count' => $count,
                ],
            );

            // kunci rotasi A/B/C supaya review per soal terlihat variasinya
            $keys = ['A', 'B', 'C'];
            for ($n = 1; $n <= $count; $n++) {
                Question::updateOrCreate(
                    ['exam_id' => $exam->id, 'stem' => "Soal DEMO $catName $n"],
                    [
                        'lesson_category_id' => $cat->id,
                        'materi' => 'Demo',
                        'tingkat' => 'sedang',
                        'type' => 'pc',
                        'options' => ['A' => 'Opsi satu', 'B' => 'Opsi dua', 'C' => 'Opsi tiga', 'D' => 'Opsi empat', 'E' => 'Opsi lima'],
                        'key' => $keys[$n % 3],
                        'explanation' => "Pembahasan demo: $catName soal $n.",
                        'indikator' => "Indikator $catName $n",
                        'status' => 'published',
                    ],
                );
            }
        }

        $owner = User::updateOrCreate(
            ['email' => 'demo@gonip.test'],
            // cast 'hashed' di User yang meng-hash — jangan Hash::make di sini
            ['name' => 'Owner Demo', 'password' => 'rahasia123'],
        );
        $owner->markEmailAsVerified();

        ExamGroupUser::updateOrCreate(
            ['exam_group_id' => $group->id, 'user_id' => $owner->id],
            ['source' => 'seed', 'expires_at' => now()->addYear()],
        );
    }
}
