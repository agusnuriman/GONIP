<?php

namespace App\Services;

use App\Models\ExamGroup;
use App\Models\Grade;
use App\Models\GradeEvent;
use App\Models\User;

class ExamAccess
{
    /** Grace sama dengan EndController & scheduler: 90s. */
    public const GRACE_SECONDS = 90;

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

    /**
     * Review Focus #6: kontak server setelah deadline + grace → sesi ditandai
     * expired saat itu juga, tidak menunggu scheduler menit berikutnya.
     */
    public static function expireIfPastDeadline(Grade $g): void
    {
        if ($g->status !== 'in_progress' || ! $g->deadline_at) {
            return;
        }
        if (now()->lte($g->deadline_at->addSeconds(self::GRACE_SECONDS))) {
            return;
        }

        $g->forceFill(['status' => 'expired'])->save();
        GradeEvent::record($g, 'expired', ['deadline_at' => $g->deadline_at->toIso8601String()]);
    }
}
