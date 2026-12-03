<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /** Grace window sesi TOTP: 8 jam (design §10). */
    public const TOTP_GRACE_SECONDS = 8 * 3600;

    /**
     * mode 'full': role admin + sesi TOTP segar (8 jam).
     * mode 'role': hanya role admin — untuk halaman setup TOTP, supaya tidak loop redirect.
     */
    public function handle(Request $request, Closure $next, string $mode = 'full'): Response
    {
        $user = $request->user();

        abort_if(! $user || $user->role !== 'admin', 403);

        if ($mode === 'role') {
            return $next($request);
        }

        $ok = $request->session()->get('totp_ok');
        $fresh = is_array($ok)
            && isset($ok['at'])
            && (now()->timestamp - Carbon::parse($ok['at'])->timestamp) < self::TOTP_GRACE_SECONDS;

        if (! $fresh) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Konfirmasi TOTP dulu.'], 403)
                : redirect('/admin/two-factor/setup');
        }

        return $next($request);
    }
}
