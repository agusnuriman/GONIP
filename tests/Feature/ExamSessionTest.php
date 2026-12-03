<?php

use App\Models\Grade;
use App\Models\User;

/** Props halaman Inertia dari respons HTML (Inertia v2: script data-page). */
function inertiaProps(\Illuminate\Testing\TestResponse $r): array
{
    preg_match('/<script data-page="app" type="application\/json">(.*?)<\/script>/s', $r->getContent(), $m);

    return json_decode($m[1], true)['props'] ?? [];
}

it('starts a grade and serves section 1 without leaking the key', function () {
    [$u, $g] = examFixture();
    $this->actingAs($u);

    $start = $this->post("/user/exam-groups/{$g->id}/start");
    $start->assertRedirect();

    $grade = Grade::where('user_id', $u->id)->firstOrFail();
    expect($grade->status)->toBe('in_progress')
        ->and($grade->current_section)->toBe(0)
        ->and($grade->tolerance_left)->toBe($g->tolerance_max)
        ->and($grade->deadline_at->timestamp)->toBeGreaterThanOrEqual($grade->started_at->timestamp + 60 * $g->duration_minutes - 5);

    $r1 = $this->get("/user/exams/{$grade->exam_id}/grades/{$grade->id}/sections/1?nextsection=1");
    $r1->assertOk()->assertInertia(fn ($p) => $p
        ->component('Exam/Section')
        ->has('questions', 3)
        ->where('grade.current_section', 1));

    $first = inertiaProps($r1)['questions'][0];
    expect($first)->not->toHaveKey('key')
        ->not->toHaveKey('explanation')
        ->toHaveKey('stem')
        ->toHaveKey('options');
});

it('streams sections in order and rejects skipping, replay, and overrun', function () {
    [$u, $g] = examFixture();
    $this->actingAs($u);
    $this->post("/user/exam-groups/{$g->id}/start");
    $grade = Grade::where('user_id', $u->id)->firstOrFail();
    $examId = $grade->exam_id;

    // maju ke 1 lalu 2 berurutan
    $this->get("/user/exams/$examId/grades/{$grade->id}/sections/1?nextsection=1")->assertOk();
    $this->get("/user/exams/$examId/grades/{$grade->id}/sections/2?nextsection=1")->assertOk();
    expect($grade->fresh()->sections_done)->toBe([1, 2]);

    // replay seksi 1 -> 403 (sudah di-seal)
    $this->get("/user/exams/$examId/grades/{$grade->id}/sections/1?nextsection=1")->assertForbidden();
    // lompat ke 4 (hanya 2 seksi) -> 403
    $this->get("/user/exams/$examId/grades/{$grade->id}/sections/4?nextsection=1")->assertForbidden();
    // kembali ke 3 pun sudah lewat ujung -> 403
    $this->get("/user/exams/$examId/grades/{$grade->id}/sections/3?nextsection=1")->assertForbidden();
});

it('refuses start for unverified email', function () {
    [, $g] = examFixture();
    $u = User::factory()->unverified()->create();
    \App\Models\ExamGroupUser::create([
        'exam_group_id' => $g->id, 'user_id' => $u->id,
        'source' => 'seed', 'expires_at' => now()->addDays(30),
    ]);
    $this->actingAs($u);

    $this->post("/user/exam-groups/{$g->id}/start")->assertForbidden();
    expect(Grade::count())->toBe(0);
});

it('refuses start without group access', function () {
    [, $g] = examFixture();
    $u = User::factory()->create();
    $u->markEmailAsVerified();
    $this->actingAs($u);

    $this->post("/user/exam-groups/{$g->id}/start")->assertForbidden();
});

it('refuses start after access expires', function () {
    [$u, $g] = examFixture();
    $g->users()->updateExistingPivot($u->id, ['expires_at' => now()->subDay()]);
    $this->actingAs($u);

    $this->post("/user/exam-groups/{$g->id}/start")->assertForbidden();
});

it('refuses start outside group active window', function () {
    [$u, $g] = examFixture();
    $g->update(['starts_at' => now()->subDays(10), 'ends_at' => now()->subDays(5)]);
    $this->actingAs($u);

    $this->post("/user/exam-groups/{$g->id}/start")->assertForbidden();
});

it('builds nextSectionUrl until the last section, then null', function () {
    [$u, $g] = examFixture();
    $this->actingAs($u);
    $this->post("/user/exam-groups/{$g->id}/start");
    $grade = Grade::where('user_id', $u->id)->firstOrFail();
    $examId = $grade->exam_id;

    $r1 = $this->get("/user/exams/$examId/grades/{$grade->id}/sections/1?nextsection=1");
    $expect2 = route('exam.section', ['exam' => $examId, 'grade' => $grade->id, 'n' => 2], false).'?nextsection=1';
    expect(inertiaProps($r1)['nextSectionUrl'])->toBe($expect2);

    $r2 = $this->get("/user/exams/$examId/grades/{$grade->id}/sections/2?nextsection=1");
    expect(inertiaProps($r2)['nextSectionUrl'])->toBeNull();
});

it('rejects accessing another users grade', function () {
    [$u, $g] = examFixture();
    $this->actingAs($u);
    $this->post("/user/exam-groups/{$g->id}/start");
    $grade = Grade::where('user_id', $u->id)->firstOrFail();

    $thief = User::factory()->create();
    $thief->markEmailAsVerified();
    $this->actingAs($thief);
    $this->get("/user/exams/{$grade->exam_id}/grades/{$grade->id}/sections/1?nextsection=1")->assertForbidden();
});
