<?php

use App\Models\Grade;
use App\Models\GradeEvent;
use App\Models\User;

it('decrements once per 60s window and locks at zero', function () {
    [$g, $user] = activeGrade(tolerance_left: 1);
    $this->actingAs($user);

    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")
        ->assertOk()
        ->assertJson(['tolerance_left' => 0, 'locked' => true]);

    // sudah locked → decrement berikutnya ditolak
    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")
        ->assertStatus(422);
});

it('rejects a second decrement inside the same 60s window without spending tolerance', function () {
    [$g, $user] = activeGrade(tolerance_left: 3);
    $this->actingAs($user);

    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")
        ->assertOk()
        ->assertJson(['tolerance_left' => 2]);

    // slot cache sama → tidak boleh turun dua kali dalam 60 detik
    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")
        ->assertStatus(422);

    expect($g->fresh()->tolerance_left)->toBe(2);
});

it('blocks section requests with 423 once the grade is locked', function () {
    [$g, $user] = activeGrade(sections: 2, tolerance_left: 1);
    $this->actingAs($user);

    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")->assertOk();
    expect($g->fresh()->locked_at)->not->toBeNull();

    $this->get("/user/exams/{$g->exam_id}/grades/{$g->id}/sections/2")->assertStatus(423);
});

it('unblocked reports false while locked and true after admin release', function () {
    [$g, $user] = activeGrade(tolerance_left: 0);
    $this->actingAs($user);

    // tolerance_left sudah 0 → decrement langsung mengunci
    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")->assertOk();

    $this->get("/user/exam-groups/{$g->exam_group_id}/grades/{$g->id}/unblocked")
        ->assertOk()
        ->assertJson(['unlocked' => false]);

    $admin = User::factory()->create(['role' => 'admin']);
    $admin->markEmailAsVerified();
    $this->actingAs($admin)->withSession(['totp_ok' => ['at' => now()]]);
    $this->post("/admin/grades/{$g->id}/release")
        ->assertRedirect();

    $this->actingAs($user)
        ->get("/user/exam-groups/{$g->exam_group_id}/grades/{$g->id}/unblocked")
        ->assertOk()
        ->assertJson(['unlocked' => true]);

    expect(GradeEvent::where('grade_id', $g->id)->pluck('event')->all())
        ->toEqual(['locked', 'released']);
});

it('records a locked event when tolerance hits zero', function () {
    [$g, $user] = activeGrade(tolerance_left: 1);
    $this->actingAs($user);

    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")->assertOk();

    expect(GradeEvent::where('grade_id', $g->id)->where('event', 'locked')->exists())->toBeTrue();
});

it('expires abandoned grades past the 90s grace via scheduler command', function () {
    [$g, $user] = activeGrade(deadline: now()->subSeconds(120));
    $this->actingAs($user);

    // schedule:run gerbangnya menit cron → tidak deterministik di test;
    // command yang sama yang dijadwalkan per menit di routes/console.php
    $this->artisan('grades:expire')->assertSuccessful();

    expect($g->fresh()->status)->toBe('expired');
    expect(GradeEvent::where('grade_id', $g->id)->where('event', 'expired')->exists())->toBeTrue();
});

it('does not expire grades still inside the grace window', function () {
    [$g, $user] = activeGrade(deadline: now()->subSeconds(30));
    $this->actingAs($user);

    $this->artisan('grades:expire')->assertSuccessful();

    expect($g->fresh()->status)->toBe('in_progress');
});

it('marks a locked grade expired when the user contacts it past the grace window', function () {
    [$g, $user] = activeGrade(tolerance_left: 0, deadline: now()->subSeconds(120));
    $this->actingAs($user);
    $g->forceFill(['locked_at' => now()])->save();

    // Review Focus #6: kontak setelah kedaluwarsa → sesi ditandai expired, bukan menunggu scheduler
    $this->get("/user/exam-groups/{$g->exam_group_id}/grades/{$g->id}/unblocked")
        ->assertOk()
        ->assertJson(['unlocked' => false]);

    expect($g->fresh()->status)->toBe('expired')
        ->and(GradeEvent::where('grade_id', $g->id)->where('event', 'expired')->exists())->toBeTrue();
});

it('check-connection is public and answers 200 ok', function () {
    $this->get('/check-connection')->assertOk()->assertSee('ok', false);
});

it('refuses tolerance decrement on someone else\'s grade', function () {
    [$g] = activeGrade(tolerance_left: 2);
    $stranger = User::factory()->create();
    $this->actingAs($stranger);

    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")
        ->assertStatus(422);

    expect($g->fresh()->tolerance_left)->toBe(2);
});
