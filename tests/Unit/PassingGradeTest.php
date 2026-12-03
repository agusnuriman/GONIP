<?php

use App\Models\PassingGrade;
use App\Models\Setting;
use App\Models\WalletEntry;
use Database\Seeders\PassingGradesTableSeeder;

it('seeds the 2026 KepmenPANRB 674/2026 thresholds', function () {
    $this->seed(PassingGradesTableSeeder::class);
    $g = PassingGrade::forYear(2026);
    expect($g)->not->toBeNull()
        ->and([$g->twk_min, $g->tiu_min, $g->tkp_min, $g->total_min])->toBe([65, 80, 166, 311]);
});

it('blocks update and delete on wallet ledger', function () {
    $e = WalletEntry::factory()->create(['amount' => 50000]);
    expect(fn () => $e->update(['amount' => 1]))->toThrow(\BadMethodCallException::class)
        ->and(fn () => $e->delete())->toThrow(\BadMethodCallException::class);
});

it('roundtrips settings via get/put', function () {
    expect(Setting::get('shop_open'))->toBeFalse();
    Setting::put('shop_open', true);
    expect(Setting::get('shop_open'))->toBeTrue()
        ->and(Setting::get('tidak_ada', 'default'))->toBe('default');
});
