<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OTPHP\TOTP;

class TwoFactorController
{
    /** Halaman setup TOTP: bikin secret kalau belum ada, tunjukkan URI + status. */
    public function setup(Request $request): Response
    {
        $user = $request->user();

        // sudah ter-enroll → secret tidak pernah dikirim lagi (kalau tidak,
        // GET setup jadi jalur bypass 2FA bagi sesi admin yang tersesat)
        if ($user->totp_confirmed) {
            return Inertia::render('Admin/TwoFactor/Setup', [
                'secret' => null,
                'provisioningUri' => null,
                'confirmed' => true,
            ]);
        }

        if (! $user->totp_secret) {
            $totp = TOTP::create();
            $totp->setLabel($user->email);
            $totp->setIssuer('GONIP');
            $user->forceFill(['totp_secret' => $totp->getSecret(), 'totp_confirmed' => false])->save();
        }

        $totp = TOTP::createFromSecret($user->totp_secret);
        $totp->setLabel($user->email);
        $totp->setIssuer('GONIP');

        return Inertia::render('Admin/TwoFactor/Setup', [
            'secret' => $user->totp_secret,
            'provisioningUri' => $totp->getProvisioningUri(),
            'confirmed' => (bool) $user->totp_confirmed,
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'regex:/^\d{6}$/']]);

        $user = $request->user();
        abort_unless($user->totp_secret, 400, 'Secret TOTP belum dibuat.');

        $totp = TOTP::createFromSecret($user->totp_secret);

        // leeway 1 periode: toleransi jam yang meleset sedikit
        if (! $totp->verify($request->string('code')->toString(), null, 1)) {
            return back()->withErrors(['code' => 'Kode TOTP salah atau kedaluwarsa.']);
        }

        $user->forceFill(['totp_confirmed' => true])->save();
        $request->session()->put('totp_ok', ['at' => now()]);

        return redirect('/admin/questions');
    }
}
