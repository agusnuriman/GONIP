<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LoginController
{
    /** Halaman login (GET) — form POST ditangani __invoke. */
    public function page(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function __invoke(LoginRequest $request): RedirectResponse
    {
        if (! $request->attempt()) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended('/user/dashboard');
    }
}
