<?php

use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\PassingGrade;
use App\Models\User;

function adminWithTotp(): User
{
    $admin = User::factory()->create(['role' => 'admin']);
    $admin->markEmailAsVerified();

    return $admin;
}

it('forbids non-admin from /admin', function () {
    $user = User::factory()->create();
    $user->markEmailAsVerified();
    $this->actingAs($user);

    $this->get('/admin/questions')->assertForbidden();
});

it('redirects admin without TOTP session to setup, not 200', function () {
    $this->actingAs(adminWithTotp());

    $this->get('/admin/questions')->assertRedirect('/admin/two-factor/setup');
});

it('lets admin with fresh TOTP manage questions', function () {
    $this->actingAs(adminWithTotp());
    session(['totp_ok' => ['at' => now()]]);

    $exam = Exam::factory()->create();
    $this->get('/admin/questions')->assertOk();

    $this->post('/admin/questions', [
        'exam_id' => $exam->id, 'materi' => 'M', 'tingkat' => 'sedang',
        'type' => 'pc', 'stem' => 'S', 'key' => 'A',
        'options' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
    ])->assertRedirect();
    $this->assertDatabaseHas('questions', ['exam_id' => $exam->id, 'stem' => 'S', 'status' => 'draft']);
});

it('expires TOTP session after 8 hours', function () {
    $this->actingAs(adminWithTotp());
    session(['totp_ok' => ['at' => now()->subHours(9)]]);

    $this->get('/admin/questions')->assertRedirect('/admin/two-factor/setup');
});

it('binds a passing grade to an exam group via admin', function () {
    $this->actingAs(adminWithTotp());
    session(['totp_ok' => ['at' => now()]]);

    $group = ExamGroup::factory()->create(['active_passing_grade_id' => null]);
    $pg = PassingGrade::factory()->create(['year' => 2026, 'track' => 'umum']);

    $this->put("/admin/exam-groups/{$group->id}", [
        'name' => $group->name,
        'duration_minutes' => 100,
        'tolerance_max' => 5,
        'shop_visible' => false,
        'active_passing_grade_id' => $pg->id,
    ])->assertRedirect();

    expect($group->fresh()->active_passing_grade_id)->toBe($pg->id);
});

it('promotes a user via app:make-admin', function () {
    $user = User::factory()->create(['email' => 'bos@gonip.test']);

    $this->artisan('app:make-admin', ['email' => 'bos@gonip.test'])->assertSuccessful();

    expect($user->fresh()->role)->toBe('admin');
});

// Review utuh 2026-12-03 (Important I6): halaman setup dan enable TOTP tidak dibatasi,
// jadi kode 6 angka bisa ditebak tanpa batas. Rute login sudah pakai throttle, ini belum.
it('membatasi percobaan kode TOTP saat enable', function () {
    $this->actingAs(adminWithTotp());
    $this->get('/admin/two-factor/setup'); // buat secret supaya enable tidak gagal lebih awal

    for ($i = 0; $i < 5; $i++) {
        $this->post('/admin/two-factor/enable', ['code' => '000000']);
    }

    $this->post('/admin/two-factor/enable', ['code' => '000000'])->assertStatus(429);
});
