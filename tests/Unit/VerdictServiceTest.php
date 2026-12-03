<?php

use App\Models\PassingGrade;
use App\Services\VerdictService;

it('fails 320 total with TIU 79 (no cross-component compensation)', function () {
    $g = finalGrade(twk: 75, tiu: 79, tkp: 166); // total 320 >= 311 tapi TIU < 80
    expect(VerdictService::assess($g))->toBe('fail');
});

it('passes when all required components and total clear the 674/2026 thresholds', function () {
    $g = finalGrade(twk: 65, tiu: 80, tkp: 166); // tepat di ambang, total 311
    expect(VerdictService::assess($g))->toBe('pass');
});

it('fails when TKP is below its minimum', function () {
    $g = finalGrade(twk: 100, tiu: 100, tkp: 100); // total 300 < 311 dan TKP < 166
    expect(VerdictService::assess($g))->toBe('fail');
});

it('is na when no passing grade row exists for the year', function () {
    $g = finalGrade(twk: 100, tiu: 100, tkp: 200);
    PassingGrade::query()->delete(); // tidak ada baris regulasi sama sekali
    expect(VerdictService::assess($g))->toBe('na');
});

it('ignores components that are not required (nullable min)', function () {
    $cumlaude = PassingGrade::create([
        'year' => 2026, 'track' => 'umum',
        'twk_min' => null, 'tiu_min' => 85, 'tkp_min' => null, 'total_min' => 311,
    ]);
    $g = finalGrade(twk: 10, tiu: 85, tkp: 220, pg: $cumlaude); // TWK/TKP rendah tak membatasi, total 315 >= 311
    expect(VerdictService::assess($g))->toBe('pass');
});
