<?php

use App\Models\Grade;
use App\Models\PassingGrade;
use App\Models\Question;
use App\Models\User;
use App\Services\VerdictService;

it('orders equal totals by TKP then TIU then TWK', function () {
    [$user, $group] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $a = rankableGrade(['twk' => 80, 'tiu' => 85, 'tkp' => 170], $group->id); // 335, TKP lebih tinggi
    $b = rankableGrade(['twk' => 90, 'tiu' => 85, 'tkp' => 160], $group->id); // 335

    $this->actingAs($user);
    $rows = inertiaProps($this->get("/user/exam-groups/{$group->id}/ranking"))['rows'];

    $idA = collect($rows)->firstWhere('grade_id', $a->id)['position'];
    $idB = collect($rows)->firstWhere('grade_id', $b->id)['position'];
    expect($idA)->toBeLessThan($idB);
});

it('hides review while the session is still in progress', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $this->actingAs($user);

    $this->get("/user/grades/{$grade->id}/questions")->assertForbidden();
});

it('shows review with key and explanation once final', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    Question::where('exam_id', $group->exams()->pluck('id'))
        ->update(['explanation' => 'Karena A.', 'indikator' => 'Ind']);
    $this->actingAs($user);

    // grade final selalu punya baris grade_answers + snapshot dari jalur grading
    $id = Question::whereIn('exam_id', $group->exams()->pluck('id'))->value('id');
    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => [$id => 'A']])->assertRedirect();

    $props = inertiaProps($this->get("/user/grades/{$grade->id}/questions"));
    $row = $props['questions']['data'][0];
    expect($row['stem'])->toBe('TWK1')
        ->and($row['key'])->toBe('A')
        ->and($row['explanation'])->toBe('Karena A.')
        ->and($row['indikator'])->toBe('Ind')
        ->and(array_key_exists('answer', $row))->toBeTrue();
});

it('denies review of someone else\'s grade', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $grade->forceFill(['status' => 'final'])->save();
    $this->actingAs(User::factory()->create());

    $this->get("/user/grades/{$grade->id}/questions")->assertForbidden();
});

it('serves an A4 pdf when final and refuses while in progress', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $this->actingAs($user);

    $this->get("/user/grades/{$grade->id}/download-pdf")->assertForbidden();

    $grade->forceFill(['status' => 'final', 'submitted_at' => now(), 'total_raw' => 1, 'tiu_raw' => 0, 'tkp_raw' => 0, 'verdict' => 'na'])->save();
    $res = $this->get("/user/grades/{$grade->id}/download-pdf");
    $res->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('application/pdf');
    expect($res->getContent())->toStartWith('%PDF');
});

it('renders the result page with component vs threshold rows', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $pg = \App\Models\PassingGrade::create([
        'year' => 2026, 'track' => 'umum',
        'twk_min' => 65, 'tiu_min' => 80, 'tkp_min' => 166, 'total_min' => 311,
    ]);
    $group->forceFill(['active_passing_grade_id' => $pg->id])->save();
    $grade->forceFill([
        'status' => 'final', 'submitted_at' => now(),
        'twk_raw' => 70, 'tiu_raw' => 79, 'tkp_raw' => 200, 'total_raw' => 349, 'verdict' => 'fail',
    ])->save();
    $this->actingAs($user);

    $props = inertiaProps($this->get("/user/grades/{$grade->id}"));
    $components = collect($props['components'])->keyBy('name');
    expect($components['TWK']['pass'])->toBeTrue()
        ->and($components['TIU']['pass'])->toBeFalse()
        ->and($props['verdict'])->toBe('fail')
        ->and($props['ranking_url'])->toBeString();
});

it('anonymizes other users on the ranking board', function () {
    [$user, $group] = gradingFixture(['TWK' => [['key' => 'A']]]);
    rankableGrade(['twk' => 70, 'tiu' => 90, 'tkp' => 170], $group->id);
    $this->actingAs($user);

    $rows = inertiaProps($this->get("/user/exam-groups/{$group->id}/ranking"))['rows'];
    $other = collect($rows)->firstWhere('mine', false);
    expect($other['name'])->not->toContain('Halo Dunia')
        ->and($other['name'])->toMatch('/^[A-Z]\.*$/');
});

// Review utuh 2026-12-03 (Minor M2): hasil yang waktu dinilai tidak punya ambang
// (verdict 'na', snapshot kosong) sempat menampilkan angka ambang yang baru dibuat
// setelah ujian, seolah-olah peserta itu dulu dinilai terhadap angka tersebut.
it('tidak menempelkan ambang yang baru dibuat pada hasil yang waktu itu na', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $grade->forceFill([
        'status' => 'final', 'submitted_at' => now(), 'verdict' => 'na',
        'threshold_snapshot' => null,
        'twk_raw' => 5, 'tiu_raw' => 0, 'tkp_raw' => 0, 'total_raw' => 5,
    ])->save();

    PassingGrade::create([
        'year' => (int) now()->format('Y'), 'track' => 'umum',
        'twk_min' => 65, 'tiu_min' => 80, 'tkp_min' => 166, 'total_min' => 311,
    ]);

    expect(VerdictService::displayThreshold($grade->fresh()))->toBeNull();

    $this->actingAs($user);
    $props = inertiaProps($this->get("/user/grades/{$grade->id}")->assertOk());
    foreach ($props['components'] as $baris) {
        expect($baris['min'])->toBeNull()->and($baris['pass'])->toBeNull();
    }

    // PDF memakai keputusan yang sama, dan tetap harus bisa dirender.
    $this->get("/user/grades/{$grade->id}/download-pdf")->assertOk();
});

it('masih mengambil ambang hidup untuk hasil final tanpa snapshot yang memang dinilai', function () {
    // Sisi lain kaidah yang sama: grade lama (pra fitur snapshot) yang verdict-nya
    // pass/fail tetap memakai baris ambang hidup, bukan ikut jadi kosong.
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    PassingGrade::create([
        'year' => (int) now()->format('Y'), 'track' => 'umum',
        'twk_min' => 65, 'tiu_min' => 80, 'tkp_min' => 166, 'total_min' => 311,
    ]);
    $grade->forceFill([
        'status' => 'final', 'submitted_at' => now(), 'verdict' => 'fail',
        'threshold_snapshot' => null, 'twk_raw' => 5, 'total_raw' => 5,
    ])->save();

    $pg = VerdictService::displayThreshold($grade->fresh());
    expect($pg)->not->toBeNull()->and($pg->twk_min)->toBe(65);
});
