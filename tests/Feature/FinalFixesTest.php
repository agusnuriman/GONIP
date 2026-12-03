<?php

use App\Models\Exam;
use App\Models\Grade;
use App\Models\Question;
use App\Models\User;
use App\Services\GradingService;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;

/* ── Critical #1: secret TOTP jangan bocor ke admin yang sudah ter-enroll ── */

it('does not leak the TOTP secret to an already-enrolled admin on setup', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $admin->markEmailAsVerified();
    $admin->forceFill(['totp_secret' => 'JBSWY3DPEHPK3PXP', 'totp_confirmed' => true])->save();
    $this->actingAs($admin);

    $props = inertiaProps($this->get('/admin/two-factor/setup')->assertOk());

    expect($props['confirmed'])->toBeTrue()
        ->and($props['secret'])->toBeNull()
        ->and($props['provisioningUri'])->toBeNull();
});

it('still shows the secret while enrolling a not-yet-confirmed admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $admin->markEmailAsVerified();
    $this->actingAs($admin);

    $props = inertiaProps($this->get('/admin/two-factor/setup')->assertOk());

    expect($props['confirmed'])->toBeFalse()
        ->and($props['secret'])->not->toBeNull();
});

/* ── Critical #2: halaman login & register harus bisa dibuka lewat GET ── */

it('serves login and register pages on GET for guests', function () {
    $this->get('/login')->assertOk()->assertInertia(fn ($p) => $p->component('Auth/Login'));
    $this->get('/register')->assertOk()->assertInertia(fn ($p) => $p->component('Auth/Register'));
});

it('redirects authenticated users away from login and register pages', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // konvensi framework: guest middleware mengembalikan ke '/'
    $this->get('/login')->assertRedirect('/');
    $this->get('/register')->assertRedirect('/');
});

/* ── Critical #3: exam.show harus mengirim prop examGroup yang dibaca halaman ── */

it('renders exam.show with the examGroup prop its page needs', function () {
    [$user, $group, $exams] = examFixture(2);
    $this->actingAs($user);

    $props = inertiaProps($this->get("/user/exam-groups/{$group->id}")->assertOk());
    $examGroup = $props['examGroup'];

    expect($examGroup['name'])->toBe($group->name)
        ->and($examGroup['duration_minutes'])->toBe($group->duration_minutes)
        ->and($examGroup['tolerance_max'])->toBe($group->tolerance_max)
        ->and(collect($examGroup['exams'])->pluck('questions_count')->all())->toBe([3, 3]);
});

it('blocks exam.show for a user without access', function () {
    [, $group] = examFixture(1);
    $stranger = User::factory()->create();
    $stranger->markEmailAsVerified();
    $this->actingAs($stranger);

    $this->get("/user/exam-groups/{$group->id}")->assertForbidden();
});

/* ── Important #4: dashboard bukan placeholder — paket & hasil muncul ── */

it('lists eligible packages and past grades on the dashboard', function () {
    [$user, $group, $exams] = examFixture(1);
    $this->actingAs($user);

    $props = inertiaProps($this->get('/user/dashboard')->assertOk());

    expect(collect($props['packages'])->pluck('id')->all())->toContain($group->id)
        ->and($props['grades'])->toBeArray();
});

it('does not list packages the user has no access to', function () {
    $user = User::factory()->create();
    $user->markEmailAsVerified();
    [, $other] = examFixture(1);
    $user->accessibleExamGroups()->attach($other->id, [
        'source' => 'seed', 'expires_at' => now()->subDay(),
    ]);
    $this->actingAs($user);

    $props = inertiaProps($this->get('/user/dashboard')->assertOk());

    // aksesnya sudah kedaluwarsa → tidak layak tampil
    expect(collect($props['packages'])->pluck('id')->all())->not->toContain($other->id);
});

/* ── Important #6: soal harus bisa dipublikasikan (jalur publish) ── */

it('publishes and unpublishes a question via admin', function () {
    $this->actingAs(adminWithTotp());
    session(['totp_ok' => ['at' => now()]]);

    $exam = Exam::factory()->create();
    $q = Question::factory()->create(['exam_id' => $exam->id, 'status' => 'draft']);

    $this->put("/admin/questions/{$q->id}/status", ['status' => 'published'])->assertRedirect();
    expect($q->fresh()->status)->toBe('published');

    $this->put("/admin/questions/{$q->id}/status", ['status' => 'draft'])->assertRedirect();
    expect($q->fresh()->status)->toBe('draft');
});

it('rejects an unknown status value on the publish route', function () {
    $this->actingAs(adminWithTotp());
    session(['totp_ok' => ['at' => now()]]);

    $exam = Exam::factory()->create();
    $q = Question::factory()->create(['exam_id' => $exam->id, 'status' => 'draft']);

    $this->put("/admin/questions/{$q->id}/status", ['status' => 'bogus'])->assertSessionHasErrors('status');
});

/* ── Important #13: jendela tolerance = 60 detik sesungguhnya, bukan slot kalender ── */

it('blocks two tolerance decrements inside one real 60s window across a minute boundary', function () {
    [$g, $user] = activeGrade(tolerance_left: 3);
    $this->actingAs($user);
    $url = "/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance";

    // menit kalender berjalan, detik ke-30
    $this->travelTo(now()->startOfMinute()->subSeconds(30));
    $this->postJson($url)->assertOk();

    // 31 detik kemudian — beda menit kalender, masih dalam 60 detik yang dijanjikan
    $this->travel(31)->seconds();
    $this->postJson($url)->assertStatus(422);
    expect($g->fresh()->tolerance_left)->toBe(2);

    // setelah jendela 60 detik lewat, decrement berikutnya boleh
    $this->travel(30)->seconds();
    Cache::forget("tol:{$g->id}"); // array cache tidak ikut dimaju-time
    $this->postJson($url)->assertOk();
});

/* ── Important #14: lock jangan jadi oracle kepemilikan — 403 untuk stranger ── */

it('returns 403 not 423 for a stranger on a locked grade section', function () {
    [$g, $owner] = activeGrade(tolerance_left: 0);
    $g->forceFill(['locked_at' => now()])->save();
    $this->actingAs(User::factory()->create()->fresh());

    $this->get("/user/exams/{$g->exam_id}/grades/{$g->id}/sections/2")->assertForbidden();
});

it('returns 403 not 423 for a stranger on a locked grade exam-end', function () {
    [$g, $owner] = activeGrade(tolerance_left: 0);
    $g->forceFill(['locked_at' => now()])->save();
    $this->actingAs(User::factory()->create()->fresh());

    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/exam-end", ['answers' => []])
        ->assertStatus(403);
});

/* ── Important #11: pasca-rilis, seksi yang sedang berjalan boleh dibuka ulang ── */

it('replays the current section after an admin release but not an older one', function () {
    [$g, $user] = activeGrade(sections: 3, tolerance_left: 1);
    $this->actingAs($user);

    $exam2 = $g->examGroup->exams()->where('section_no', 2)->firstOrFail();
    $this->get("/user/exams/{$exam2->id}/grades/{$g->id}/sections/2")->assertOk();

    $g->forceFill(['locked_at' => now()])->save();
    $this->get("/user/exams/{$exam2->id}/grades/{$g->id}/sections/2")->assertStatus(423);

    $g->release();
    $this->get("/user/exams/{$exam2->id}/grades/{$g->id}/sections/2")->assertOk();
    $this->get("/user/exams/{$exam2->id}/grades/{$g->id}/sections/1")->assertForbidden();
});

/* ── Important #7: guard exam-end di dalam transaksi — submit ganda tidak menimpa ── */

it('refuses to re-grade a grade that flipped final concurrently', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $this->actingAs($user);

    $id = Question::whereIn('exam_id', $group->exams()->pluck('id'))->value('id');
    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => [$id => 'A']])->assertRedirect();
    expect($grade->fresh()->twk_raw)->toBe(5);

    // dua request paralel membaca model yang sama sebelum transaksi: yang kedua harus gagal, bukan menimpa
    $stale = Grade::find($grade->id);
    $thrown = null;
    try {
        GradingService::finish($stale, [$id => 'B']);
    } catch (HttpException $e) {
        $thrown = $e;
    }
    expect($thrown)->not->toBeNull()
        ->and($thrown->getStatusCode())->toBe(409);

    expect($grade->fresh()->twk_raw)->toBe(5);
});

/* ── Important #16/#17: hasil final terbaca dari snapshot, bukan tabel hidup ── */

it('snapshots the threshold so later edits do not rewrite history', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $pg = \App\Models\PassingGrade::create([
        'year' => 2026, 'track' => 'umum',
        'twk_min' => 65, 'tiu_min' => 80, 'tkp_min' => 166, 'total_min' => 311,
    ]);
    $group->forceFill(['active_passing_grade_id' => $pg->id])->save();
    $this->actingAs($user);

    $id = Question::whereIn('exam_id', $group->exams()->pluck('id'))->value('id');
    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => [$id => 'A']])->assertRedirect();

    $snapshot = $grade->fresh()->threshold_snapshot;
    expect($snapshot)->not->toBeNull()
        ->and($snapshot['twk_min'])->toBe(65);

    $pg->forceFill(['twk_min' => 999])->save();

    $props = inertiaProps($this->get("/user/grades/{$grade->id}")->assertOk());
    $twk = collect($props['components'])->firstWhere('name', 'TWK');
    expect($twk['min'])->toBe(65);
});

it('snapshots the question so later bank edits do not rewrite the review', function () {
    [$user, $group, $grade] = gradingFixture(['TWK' => [['key' => 'A']]]);
    $this->actingAs($user);

    $q = Question::whereIn('exam_id', $group->exams()->pluck('id'))->first();
    $this->post("/user/exams/{$grade->exam_id}/grades/{$grade->id}/exam-end",
        ['answers' => [$q->id => 'A']])->assertRedirect();

    expect($grade->gradeAnswers()->first()->question_snapshot)->not->toBeNull();

    // soal di-rename bank-nya setelah ujian selesai → review tetap memakai snapshot
    $q->forceFill(['stem' => 'GANTI TOTAL'])->save();
    $props = inertiaProps($this->get("/user/grades/{$grade->id}/questions")->assertOk());

    expect($props['questions']['data'][0]['stem'])->toBe('TWK1');
});
