<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home', ['greeting' => 'GONIP']);

Route::post('/register', RegisterController::class)->middleware('throttle:auth-slow')->name('register');
Route::post('/login', LoginController::class)->middleware('throttle:auth-slow')->name('login');
Route::post('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');

Route::get('/email/verify', [VerificationController::class, 'notice'])
    ->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->middleware(['auth', 'signed'])->name('verification.verify');
Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// Placeholder sampai Task 6 membangun dashboard sungguhan.
Route::inertia('/user/dashboard', 'User/Dashboard')->middleware(['auth', 'verified'])->name('user.dashboard');
