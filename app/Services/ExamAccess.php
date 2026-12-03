<?php

namespace App\Services;

use App\Models\ExamGroup;
use App\Models\User;

class ExamAccess
{
    /**
     * Gate layak ikut paket: email verif, ada akses (pivot) belum kedaluwarsa,
     * dan group aktif dalam jendela starts_at..ends_at.
     */
    public static function assertUsable(User $user, ExamGroup $group): void
    {
        abort_if(! $user->hasVerifiedEmail(), 403, 'Email belum diverifikasi.');

        $now = now();
        abort_if($group->starts_at && $now->lt($group->starts_at), 403, 'Paket belum dibuka.');
        abort_if($group->ends_at && $now->gt($group->ends_at), 403, 'Paket sudah ditutup.');

        $grant = $user->accessibleExamGroups()->whereKey($group->id)->first();
        abort_if(! $grant, 403, 'Tidak punya akses paket ini.');
        abort_if($grant->pivot->expires_at && $now->gt($grant->pivot->expires_at), 403, 'Akses sudah kedaluwarsa.');
    }
}
