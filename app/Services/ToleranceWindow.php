<?php

namespace App\Services;

use App\Models\Grade;
use Illuminate\Support\Facades\Cache;

/**
 * Satu decrement tolerance per 60 detik per grade (Review Focus #3).
 * Key tunggal per grade + TTL 60: add() atomik, jadi jendela bergulir
 * sesungguhnya — slot menit kalender bisa meleset 1s..60s.
 */
class ToleranceWindow
{
    public static function allow(Grade $g): bool
    {
        return Cache::add("tol:{$g->id}", 1, 60);
    }
}
