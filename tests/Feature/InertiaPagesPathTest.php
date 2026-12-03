<?php

use Illuminate\Support\Facades\App;

// Kegagalan CI Linux 2026-12-03 (empat assertInertia merah, nol di Windows):
// direktori halaman bernama resources/js/Pages (P besar) seperti konvensi Inertia,
// sedangkan default package menunjuk resource_path('js/pages') (p kecil). NTFS tidak
// peka huruf sehingga path itu tetap ketemu; ext4 peka, view-finder melempar
// InvalidArgumentException, dan AssertableInertia::component() mengubahnya jadi
// "Inertia page component file [X] does not exist.".

it('menuju direktori halaman Inertia dengan kapitalisasi yang sama seperti di disk', function () {
    // Perbandingan string, bukan is_dir(): is_dir() tetap benar di Windows walau
    // kapitalisasinya salah, jadi hanya perbandingan teks yang menangkap bug ini.
    expect(config('inertia.pages.paths'))->toBe([resource_path('js/Pages')]);
});

it('menemukan komponen halaman berhuruf besar lewat view-finder Inertia', function () {
    $finder = App::make('inertia.view-finder');

    foreach (['Home', 'Auth/Login', 'Grade/Show', 'Exam/Section'] as $component) {
        expect($finder->find($component))->toBeString();
    }
});
