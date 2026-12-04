<?php

use App\Models\User;

/**
 * Jalan masuk aplikasi. Sampai M1 selesai, halaman "/" adalah placeholder tanpa
 * tautan dan tidak ada layout global: siapa pun yang membuka situs tidak punya
 * cara menuju login, dan halaman admin tidak saling terhubung. Perbaikan itu butuh
 * satu hal di sisi server: komponen Vue harus tahu siapa yang sedang login dan
 * role-nya, supaya header bisa menawarkan Dashboard, Admin, atau Masuk.
 */

it('membagikan user yang sedang login beserta role ke semua halaman inertia', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/user/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('User/Dashboard')
            ->where('auth.user.id', $user->id)
            ->where('auth.user.email', $user->email)
            ->where('auth.user.role', 'user')
        );
});

it('membagikan null saat pengunjung belum login', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('auth.user', null));
});

it('tidak membocorkan kolom rahasia user ke halaman inertia', function () {
    $user = User::factory()->create();
    // totp_secret sengaja tidak ada di #[Fillable], jadi diisi lewat forceFill.
    $user->forceFill(['totp_secret' => 'SECRETRAHASIA'])->save();

    $auth = inertiaProps(
        $this->actingAs($user)->get('/user/dashboard')->assertOk()
    )['auth'];

    // Yang boleh keluar hanya identitas untuk header. Password hash, token
    // remember, dan secret TOTP tidak boleh ada di payload yang terbaca siapa pun
    // setelah login.
    expect($auth['user'])->toBeArray()
        ->and(array_keys($auth['user']))->toBe(['id', 'name', 'email', 'role'])
        ->and($auth['user'])->not->toHaveKey('password')
        ->and($auth['user'])->not->toHaveKey('remember_token')
        ->and($auth['user'])->not->toHaveKey('totp_secret');
});
