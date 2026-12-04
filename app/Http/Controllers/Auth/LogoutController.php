<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Penutup sesi. Route ini closure terakhir yang masih memegang operasi tulis di
 * web.php (invalidate sesi + regenerate token CSRF), sama seperti route release
 * yang sudah lebih dulu dipindahkan ke controller.
 */
class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
