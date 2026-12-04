<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gerbang login/register: 6 percobaan per menit per IP (desain §10).
        RateLimiter::for('auth-slow', function (Request $request) {
            return Limit::perMinute(6)->by($request->ip());
        });

        // Heartbeat tolerance: desain §10 menyebut route ini dibatasi per user DAN
        // per IP. Jendela 60 detik di controller menolak jawaban ganda, tetapi tiap
        // percobaan tetap melewati auth, session, dan query — jadi ember dihitung di
        // depan controller. Ujian penuh hanya menghasilkan sekitar tiga panggilan
        // per menit, jadi 10 memberi ruang dua kali lipat tanpa memotong user asli.
        RateLimiter::for('tolerance-guard', function (Request $request) {
            return Limit::perMinute(10)
                ->by(($request->user()?->id ?? 'guest').':'.$request->ip());
        });

        // Deploy selalu di belakang proxy (nginx / CDN). Tanpa daftar yang dipercaya,
        // Request::ip() = alamat proxy, sehingga limiter auth 6/menit menyusut jadi
        // satu ember global: satu penyerang mengunci seluruh situs dari login.
        if ($proxies = config('gonip.trusted_proxies')) {
            TrustProxies::at($proxies);
        }

        // Desain §10: HTTPS only. Ditegakkan dari environment, bukan dari .env, supaya
        // produksi tidak bisa lupa menyalakannya dan dev http tetap bisa dipakai.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            $this->app['config']->set('session.secure', true);
        }
    }
}
