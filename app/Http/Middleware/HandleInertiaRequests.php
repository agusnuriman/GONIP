<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // Yang sedang login, khusus untuk header global (menu Dashboard/Admin/Masuk
            // dan tombol Keluar). Inertia tidak membagikan ini secara bawaan; tanpa
            // properti ini komponen Vue tidak bisa tahu siapa yang sedang login.
            // Whitelist eksplisit, bukan $user->toArray(): password hash, remember_token,
            // dan totp_secret tidak boleh masuk payload yang terbaca di browser.
            'auth' => [
                'user' => fn () => ($user = $request->user())
                    ? [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                    ]
                    : null,
            ],
            'flash' => [
                'ok' => fn () => $request->session()->get('ok'),
                'import_failed' => fn () => $request->session()->get('import_failed'),
                'errors' => fn () => $request->session()->get('errors')?->getBag('default')->all() ?? [],
            ],
        ];
    }
}
