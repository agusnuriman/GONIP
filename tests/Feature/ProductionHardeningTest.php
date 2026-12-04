<?php

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Gerbang rilis. Empat kendali yang diminta desain §10 tapi belum ada di kode M1:
 * rate limit per route pada decrement-tolerance, HTTPS + cookie secure di produksi,
 * daftar proxy yang dipercaya, dan kontrak .env.example.
 */

it('memotong heartbeat tolerance yang dikirim terus-menerus dengan 429', function () {
    // ToleranceWindow menolak duplikat dalam 60 detik dengan 422, tapi itu keputusan
    // controller: setiap percobaan tetap melewati auth, session, dan query. Tanpa
    // throttle di route, script bisa memukul endpoint ini tanpa batas.
    [$g, $user] = activeGrade(tolerance_left: 5);
    $this->actingAs($user);

    $status = null;
    for ($i = 0; $i < 11; $i++) {
        $status = $this->postJson(
            "/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance"
        )->getStatusCode();
    }

    expect($status)->toBe(429);
});

it('memaksa skema https dan cookie sesi secure saat environment production', function () {
    $this->app['env'] = 'production';
    (new AppServiceProvider($this->app))->boot();

    expect(URL::to('/login'))->toStartWith('https://')
        ->and(config('session.secure'))->toBeTrue();
});

// Penjaga supaya perbaikan di atas tidak ikut merusak dev http dan staging.
it('tidak memaksa https di environment selain production', function () {
    (new AppServiceProvider($this->app))->boot();

    expect(URL::to('/login'))->toStartWith('http://')
        ->and(config('session.secure'))->not->toBeTrue();
});

it('hanya membaca X-Forwarded-For dari proxy yang dipercaya', function () {
    // Tanpa daftar proxy terpercaya, $request->ip() di belakang nginx = alamat proxy.
    // Limiter login 6/menit lalu menyusut jadi satu ember global: satu penyerang
    // mengunci seluruh situs dari login. Header XFF juga tidak boleh dipercaya buta.
    config()->set('gonip.trusted_proxies', ['198.51.100.7']);
    (new AppServiceProvider($this->app))->boot();

    try {
        $dariProxy = Request::create('/login', 'POST', [], [], [], [
            'REMOTE_ADDR' => '198.51.100.7',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
        ]);
        (new TrustProxies)->handle($dariProxy, fn ($r) => $r);
        expect($dariProxy->ip())->toBe('203.0.113.9');

        $palsu = Request::create('/login', 'POST', [], [], [], [
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_X_FORWARDED_FOR' => '8.8.8.8',
        ]);
        (new TrustProxies)->handle($palsu, fn ($r) => $r);
        expect($palsu->ip())->toBe('203.0.113.10');
    } finally {
        TrustProxies::flushState();
    }
});

it('mendeklarasikan identitas GONIP dan kontrak proxy di .env.example', function () {
    // File ini yang disalin deployer dan yang dipakai CI. Nilai sisa scaffold
    // (APP_NAME=Laravel, APP_LOCALE=en) ikut naik ke produksi: nama aplikasi
    // muncul di mail dan VITE_APP_NAME, dan locale UI tidak pernah Indonesia.
    $contoh = file_get_contents(base_path('.env.example'));

    expect($contoh)->toMatch('/^APP_NAME=GONIP$/m')
        ->and($contoh)->toMatch('/^APP_LOCALE=id$/m')
        ->and($contoh)->toMatch('/^TRUSTED_PROXIES=/m');
});
