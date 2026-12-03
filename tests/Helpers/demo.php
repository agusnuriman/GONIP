<?php

use App\Models\ExamGroup;
use App\Models\User;

/**
 * Jalankan seeder demo dan ambil [user owner, exam group demo].
 *
 * @return array{0: User, 1: ExamGroup}
 */
function demoOwner(): array
{
    (new \Database\Seeders\DemoTryoutSeeder)->run();

    $user = User::where('email', 'demo@gonip.test')->firstOrFail();
    $group = ExamGroup::where('name', 'SIMULASI SKD DEMO')->firstOrFail();

    return [$user, $group];
}
