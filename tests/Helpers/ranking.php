<?php

use App\Models\Grade;
use App\Models\User;

/**
 * Grade final untuk layar hasil/peringkat: user + skor komponen + verdict 'na'.
 *
 * @param  array{twk: int, tiu: int, tkp: int}  $scores
 */
function rankableGrade(array $scores, int $examGroupId): Grade
{
    $user = User::factory()->create(['name' => 'Halo Dunia']);
    $user->markEmailAsVerified();

    return Grade::create([
        'exam_group_id' => $examGroupId,
        'user_id' => $user->id,
        'status' => 'final',
        'started_at' => now()->subMinutes(90),
        'deadline_at' => now(),
        'submitted_at' => now(),
        'tolerance_left' => 3,
        'current_section' => 1,
        'sections_done' => [1],
        'twk_raw' => $scores['twk'],
        'tiu_raw' => $scores['tiu'],
        'tkp_raw' => $scores['tkp'],
        'total_raw' => $scores['twk'] + $scores['tiu'] + $scores['tkp'],
        'verdict' => 'na',
    ]);
}
