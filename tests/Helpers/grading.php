<?php

use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\ExamGroupUser;
use App\Models\Grade;
use App\Models\LessonCategory;
use App\Models\PassingGrade;
use App\Models\Question;
use App\Models\User;

/**
 * Grade final jadi untuk uji verdict: angka KepmenPANRB 674/2026 umum
 * (TWK 65 / TIU 80 / TKP 166 / kumulatif 311) dipasang sebagai ambang aktif.
 */
function finalGrade(int $twk, int $tiu, int $tkp, ?PassingGrade $pg = null): Grade
{
    $pg ??= PassingGrade::create([
        'year' => 2026, 'track' => 'umum',
        'twk_min' => 65, 'tiu_min' => 80, 'tkp_min' => 166, 'total_min' => 311,
    ]);

    $group = ExamGroup::create([
        'name' => 'Paket Verdict', 'duration_minutes' => 100, 'tolerance_max' => 5,
        'active_passing_grade_id' => $pg->id,
    ]);

    return Grade::create([
        'exam_group_id' => $group->id,
        'user_id' => User::factory()->create()->id,
        'status' => 'final',
        'started_at' => now()->subMinutes(100),
        'deadline_at' => now(),
        'submitted_at' => now(),
        'tolerance_left' => 5,
        'current_section' => 3,
        'sections_done' => [1, 2, 3],
        'twk_raw' => $twk, 'tiu_raw' => $tiu, 'tkp_raw' => $tkp,
        'total_raw' => $twk + $tiu + $tkp,
    ]);
}

/**
 * Fixture grading: 1 seksi per kategori (TWK/TIU/TKP), user punya akses.
 *
 * @param  array<string, list<array{key: string, published?: bool}>>  $spec
 * @return array{0: User, 1: ExamGroup, 2: Grade}
 */
function gradingFixture(array $spec): array
{
    $user = User::factory()->create();
    $user->markEmailAsVerified();

    $group = ExamGroup::create([
        'name' => 'Paket Grading', 'duration_minutes' => 100, 'tolerance_max' => 5,
    ]);
    ExamGroupUser::create([
        'exam_group_id' => $group->id, 'user_id' => $user->id,
        'source' => 'seed', 'expires_at' => now()->addDays(30),
    ]);

    $sectionNo = 0;
    foreach ($spec as $catName => $questions) {
        $sectionNo++;
        $cat = LessonCategory::firstOrCreate(['name' => $catName], ['code' => strtoupper($catName)]);
        $exam = Exam::create([
            'exam_group_id' => $group->id,
            'lesson_category_id' => $cat->id,
            'section_no' => $sectionNo,
            'title' => "Seksi $catName",
            'questions_count' => count($questions),
        ]);
        foreach ($questions as $i => $q) {
            Question::create([
                'exam_id' => $exam->id,
                'lesson_category_id' => $cat->id,
                'materi' => 'M', 'tingkat' => 'sedang', 'type' => 'pc',
                'stem' => "$catName".($i + 1),
                'options' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
                'key' => $q['key'],
                'status' => ($q['published'] ?? true) ? 'published' : 'draft',
            ]);
        }
    }

    $firstExam = $group->exams()->orderBy('section_no')->first();
    $grade = Grade::create([
        'exam_group_id' => $group->id,
        'user_id' => $user->id,
        'exam_id' => $firstExam->id,
        'status' => 'in_progress',
        'started_at' => now()->subMinute(),
        'deadline_at' => now()->addMinutes(100),
        'tolerance_left' => 5,
        'current_section' => $group->exams()->count(),
        'sections_done' => range(1, $group->exams()->count()),
    ]);

    return [$user, $group, $grade];
}
