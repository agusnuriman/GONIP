<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController
{
    /** Halaman register (GET) — form POST ditangani __invoke. */
    public function page(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function __invoke(RegisterRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        event(new Registered($user)); // memicu kirim email verifikasi (User implements MustVerifyEmail)
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/user/dashboard');
    }
}
