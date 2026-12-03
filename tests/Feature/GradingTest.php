<?php

use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('grades a full submission and stores verdict + total', function () {
    [$user, $group, $grade] = gradingFixture([
        'TWK' => [['key' => 'A'], ['key' => 'B']],
        'TIU' => [['key' => 'C'], ['key' => 'C']],
        'TKP' => [['key' => 'E'], ['key' => 'A']],
    ]);
    $this->actingAs($user);

    $q = Question::whereIn('exam_id', $group->exams()->pluck('id'))->pluck('id', 'stem');
    $answers = [
        $q['TWK1'] => 'A', $q['TWK2'] => 'B',           // benar: 5 per soal → 10
        $q['TIU1'] => 'C', $q['TIU2'] => 'A',           // 1 benar: 5
        $q['TKP1'] => 'E', $q['TKP2'] => 'B',           // benar 5, salah 1 → 6
    ];

    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => $answers])->assertRedirect();

    $grade->refresh();
    expect($grade->status)->toBe('final')
        ->and($grade->twk_raw)->toBe(10)
        ->and($grade->tiu_raw)->toBe(5)
        ->and($grade->tkp_raw)->toBe(6)
        ->and($grade->total_raw)->toBe(21)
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
    expect($grade->twk_raw)->toBe(5)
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
    expect($grade->tiu_raw)->toBe(100) // 5 per benar (maks 35 soal TIU = 175), yang kosong nilai 0
        ->and($grade->total_raw)->toBe(100);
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

    // temuan #8: menyentuh sesi yang sudah lewat deadline + grace menandainya expired, bukan menggantung
    expect($grade->fresh()->status)->toBe('expired');
});

it('refuses a second submission with 409', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $this->actingAs($user);

    $url = "/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end";
    $this->post($url, ['answers' => []])->assertRedirect();
    $this->post($url, ['answers' => []])->assertStatus(409);
});

it('menulis seluruh jawaban dalam satu statement tanpa savepoint', function () {
    // 30 pemanggilan updateOrCreate = 30 SELECT + 30 INSERT + satu SAVEPOINT per
    // baris. Regresi ini mengunci bentuk tulisnya: satu statement, nol savepoint.
    // Bentuk lama gagal 500 (error 14 "unable to open database file") di server
    // dev dengan sqlite berbentuk file, sementara suite :memory: tidak melihatnya.
    [$user, $group, $grade] = gradingFixture(['TWK' => array_fill(0, 30, ['key' => 'A'])]);
    $this->actingAs($user);

    $ids = Question::whereIn('exam_id', $group->exams()->pluck('id'))->orderBy('id')->pluck('id');
    $answers = $ids->mapWithKeys(fn ($id) => [$id => 'A'])->all();

    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = strtolower($query->sql);
    });

    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => $answers])->assertRedirect();

    $answerWrites = array_values(array_filter(
        $queries,
        fn ($sql) => str_contains($sql, 'grade_answers') && str_contains($sql, 'insert'),
    ));
    $savepoints = array_values(array_filter($queries, fn ($sql) => str_contains($sql, 'savepoint')));

    expect($answerWrites)->toHaveCount(1)
        ->and($savepoints)->toBe([]);
    expect($grade->fresh()->gradeAnswers()->count())->toBe(30);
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

it('caps a perfect full paper at the spec maximum of 550', function () {
    [$user, $group, $grade] = gradingFixture([
        'TWK' => array_fill(0, 45, ['key' => 'A']),
        'TIU' => array_fill(0, 35, ['key' => 'A']),
        'TKP' => array_fill(0, 30, ['key' => 'A']),
    ]);
    $this->actingAs($user);

    $ids = Question::whereIn('exam_id', $group->exams()->pluck('id'))->pluck('id');
    $answers = $ids->mapWithKeys(fn ($id) => [$id => 'A'])->all();
    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => $answers])->assertRedirect();

    $grade->refresh();
    expect($grade->twk_raw)->toBe(225)
        ->and($grade->tiu_raw)->toBe(175)
        ->and($grade->tkp_raw)->toBe(150)
        ->and($grade->total_raw)->toBe(550);
});
