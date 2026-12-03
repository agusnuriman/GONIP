<?php

use App\Models\Question;
use App\Models\User;

it('grades a full submission and stores verdict + total', function () {
    [$user, $group, $grade] = gradingFixture([
        'TWK' => [['key' => 'A'], ['key' => 'B']],
        'TIU' => [['key' => 'C'], ['key' => 'C']],
        'TKP' => [['key' => 'E'], ['key' => 'A']],
    ]);
    $this->actingAs($user);

    $q = Question::whereIn('exam_id', $group->exams()->pluck('id'))->pluck('id', 'stem');
    $answers = [
        $q['TWK1'] => 'A', $q['TWK2'] => 'B',           // benar: 2
        $q['TIU1'] => 'C', $q['TIU2'] => 'A',           // 1 benar: 1
        $q['TKP1'] => 'E', $q['TKP2'] => 'B',           // benar 5, salah 1 → 6
    ];

    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => $answers])->assertRedirect();

    $grade->refresh();
    expect($grade->status)->toBe('final')
        ->and($grade->twk_raw)->toBe(2)
        ->and($grade->tiu_raw)->toBe(1)
        ->and($grade->tkp_raw)->toBe(6)
        ->and($grade->total_raw)->toBe(9)
        ->and($grade->verdict)->toBe('na') // belum ada passing grade → na
        ->and($grade->submitted_at)->not->toBeNull();

    expect(\App\Models\GradeEvent::where('grade_id', $grade->id)->where('event', 'submitted')->exists())->toBeTrue();
});

it('scores unanswered questions as zero but still records them', function () {
    [$user, $group, $grade] = gradingFixture([
        'TWK' => [['key' => 'A'], ['key' => 'B'], ['key' => 'C']],
    ]);
    $this->actingAs($user);

    $ids = Question::whereIn('exam_id', $group->exams()->pluck('id'))->orderBy('id')->pluck('id');
    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => [$ids[0] => 'A']])->assertRedirect();

    $grade->refresh();
    expect($grade->twk_raw)->toBe(1)
        ->and($grade->gradeAnswers()->count())->toBe(3)
        ->and($grade->gradeAnswers()->where('is_correct', false)->count())->toBe(2);
});

it('submits only 20 of 30 answers, the rest are zero', function () {
    [$user, $group, $grade] = gradingFixture([
        'TIU' => array_fill(0, 30, ['key' => 'A']),
    ]);
    $this->actingAs($user);

    $ids = Question::whereIn('exam_id', $group->exams()->pluck('id'))->orderBy('id')->pluck('id');
    $answers = [];
    foreach ($ids->take(20) as $id) {
        $answers[$id] = 'A';
    }

    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => $answers])->assertRedirect();

    $grade->refresh();
    expect($grade->tiu_raw)->toBe(20) // 1 per benar, yang kosong nilai 0
        ->and($grade->total_raw)->toBe(20);
});

it('ignores answer values outside A-E (question scores zero)', function () {
    [$user, $group, $grade] = gradingFixture([
        'TWK' => [['key' => 'A']],
    ]);
    $this->actingAs($user);

    $id = Question::whereIn('exam_id', $group->exams()->pluck('id'))->value('id');
    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => [$id => 'Z']])->assertRedirect();

    expect($grade->fresh()->twk_raw)->toBe(0);
});

it('refuses submission past the 90s grace window with 409', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $grade->forceFill(['deadline_at' => now()->subSeconds(120)])->save();
    $this->actingAs($user);

    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => []])->assertStatus(409);

    expect($grade->fresh()->status)->toBe('in_progress');
});

it('refuses a second submission with 409', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $this->actingAs($user);

    $url = "/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end";
    $this->post($url, ['answers' => []])->assertRedirect();
    $this->post($url, ['answers' => []])->assertStatus(409);
});

it('refuses someone else\'s grade', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $stranger = User::factory()->create();
    $this->actingAs($stranger);

    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => []])->assertForbidden();
});

it('refuses a locked grade with 423', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $grade->forceFill(['locked_at' => now()])->save();
    $this->actingAs($user);

    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => []])->assertStatus(423);
});
