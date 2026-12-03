<?php

namespace App\Services;

use App\Models\Grade;
use Illuminate\Support\Facades\Cache;

/**
 * Satu decrement tolerance per 60 detik per grade (Review Focus #3).
 * Key cache per slot menit — add() atomik: pemenang slot yang boleh kurangi.
 */
class ToleranceWindow
{
    public static function allow(Grade $g): bool
    {
        $slot = now()->format('YmdHi');

        return Cache::add("tol:{$g->id}:{$slot}", 1, 60);
    }
}
