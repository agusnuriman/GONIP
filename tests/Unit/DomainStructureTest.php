<?php

use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\LessonCategory;
use App\Models\Question;
use Illuminate\Database\QueryException;

it('groups exams by lesson category sections and questions belong to an exam', function () {
    $group = ExamGroup::factory()->create(['tolerance_max' => 5]);
    $tiu = LessonCategory::factory()->create(['code' => 'tiu', 'name' => 'Tes Intelegensia Umum']);
    $exam = Exam::factory()->for($group, 'examGroup')->for($tiu)->create(['section_no' => 1]);
    $q = Question::factory()->for($exam, 'exam')->create([
        'key' => 'B', 'tingkat' => 'sedang', 'status' => 'published']);

    expect($exam->questions)->toHaveCount(1)
        ->and($q->lessonCategory->code)->toBe('tiu')
        ->and($q->examGroup->id)->toBe($group->id);
});

it('enforces unique section_no per exam group', function () {
    $group = ExamGroup::factory()->create();
    $cat = LessonCategory::factory()->create(['code' => 'twk']);
    Exam::factory()->for($group, 'examGroup')->for($cat)->create(['section_no' => 2]);

    expect(fn () => Exam::factory()->for($group, 'examGroup')->for($cat)->create(['section_no' => 2]))
        ->toThrow(QueryException::class);
});

it('records paid access pivot with source and expiry', function () {
    $group = ExamGroup::factory()->create();
    $user = \App\Models\User::factory()->create();
    \App\Models\ExamGroupUser::factory()->for($group, 'examGroup')->for($user)->create([
        'source' => 'seed',
    ]);

    expect($user->fresh()->accessibleExamGroups()->pluck('exam_groups.id'))->toContain($group->id);
});
