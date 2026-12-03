<?php

use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\ExamGroupUser;
use App\Models\Grade;
use App\Models\LessonCategory;
use App\Models\Question;
use App\Models\User;

/**
 * Fixture sesi ujian: user terverifikasi + akses seed, paket dengan N seksi
 * (@3 soal published per seksi). Return [user, examGroup, exams[]].
 *
 * @return array{0: User, 1: ExamGroup, 2: array<int, Exam>}
 */
function examFixture(int $sections = 2, int $perSection = 3): array
{
    $user = User::factory()->create();
    $user->markEmailAsVerified();

    $lesson = LessonCategory::factory()->create(['name' => 'TIU']);
    $group = ExamGroup::factory()->create(['lesson_category_id' => $lesson->id]);
    ExamGroupUser::create([
        'exam_group_id' => $group->id,
        'user_id' => $user->id,
        'source' => 'seed',
        'expires_at' => now()->addDays(30),
    ]);

    $exams = [];
    for ($i = 1; $i <= $sections; $i++) {
        $exams[$i] = Exam::factory()->create([
            'exam_group_id' => $group->id,
            'lesson_category_id' => $lesson->id,
            'section_no' => $i,
            'title' => "Seksi $i",
        ]);
        foreach (range(1, $perSection) as $n) {
            Question::factory()->published()->create([
                'exam_id' => $exams[$i]->id,
                'lesson_category_id' => $lesson->id,
                'stem' => "Soal $i-$n",
            ]);
        }
        $exams[$i]->update(['questions_count' => $perSection]);
    }

    return [$user, $group, $exams];
}

/**
 * Grade in_progress di atas fixture examFixture + user pemiliknya (sudah login-able).
 *
 * @return array{0: Grade, 1: User}
 */
function activeGrade(int $sections = 2, int $tolerance_left = 5, ?\DateTimeInterface $deadline = null): array
{
    [$user, $group, $exams] = examFixture($sections);

    $grade = Grade::create([
        'exam_group_id' => $group->id,
        'user_id' => $user->id,
        'exam_id' => $exams[1]->id,
        'status' => 'in_progress',
        'started_at' => now(),
        'deadline_at' => $deadline ?? now()->addMinutes(100),
        'tolerance_left' => $tolerance_left,
        'current_section' => 1,
        'sections_done' => [1],
    ]);

    return [$grade, $user];
}
