<?php

use App\Models\User;

// Review utuh 2026-12-03 (M1): POST /admin/grades/{grade}/release sudah ada dan benar,
// tetapi tidak ada satu pun kendali di panel yang memanggilnya. Peserta yang kehabisan
// toleransi melihat "Menunggu rilis admin…" selamanya kecuali admin menyusun request
// sendiri. Panel paket ujian adalah tempat admin sudah berada, jadi daftarnya hidup di sana.

function panelAdmin(): User
{
    $admin = User::factory()->create(['role' => 'admin']);
    $admin->markEmailAsVerified();

    return $admin;
}

/** Kunci satu sesi dengan menghabiskan toleransi lewat jalur asli (bukan update DB). */
function lockOneSession(object $test): array
{
    [$grade, $user] = activeGrade(tolerance_left: 1);
    $test->actingAs($user);
    $test->postJson("/user/exams/{$grade->exam_id}/grades/{$grade->id}/decrement-tolerance")->assertOk();

    return [$grade->fresh(), $user];
}

it('mencatat sesi terkunci di panel paket ujian beserta identitas pesertanya', function () {
    [$grade, $user] = lockOneSession($this);
    expect($grade->locked_at)->not->toBeNull();

    $this->actingAs(panelAdmin())->withSession(['totp_ok' => ['at' => now()]]);
    $locked = collect(inertiaProps($this->get('/admin/exam-groups')->assertOk())['lockedGrades']);

    expect($locked)->toHaveCount(1)
        ->and($locked[0]['id'])->toBe($grade->id)
        ->and($locked[0]['user_name'])->toBe($user->name)
        ->and($locked[0]['group_name'])->toBe($grade->examGroup->name);
});

it('tidak menampilkan sesi yang belum terkunci', function () {
    activeGrade(tolerance_left: 3);

    $this->actingAs(panelAdmin())->withSession(['totp_ok' => ['at' => now()]]);

    expect(inertiaProps($this->get('/admin/exam-groups')->assertOk())['lockedGrades'])->toBeArray()->toHaveCount(0);
});

it('melepas kunci sesi dari panel sehingga daftar kembali kosong', function () {
    [$grade] = lockOneSession($this);
    $admin = panelAdmin();

    $this->actingAs($admin)->withSession(['totp_ok' => ['at' => now()]]);
    $this->post("/admin/grades/{$grade->id}/release")->assertRedirect();

    $this->get('/admin/exam-groups')->assertOk();
    expect(collect(inertiaProps($this->get('/admin/exam-groups')->assertOk())['lockedGrades'])
        ->pluck('id'))->not->toContain($grade->id)
        ->and($grade->fresh()->locked_at)->toBeNull();
});
