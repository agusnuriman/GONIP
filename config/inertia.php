<?php

// Hanya blok `pages` yang dituliskan di sini. ServiceProvider Inertia memakai
// mergeConfigFrom() (array_merge lapis pertama), jadi kunci lain — ssr, testing,
// devtools, history — tetap memakai default package; tidak perlu menyalin seluruh
// file konfigurasi ke proyek.
//
// `paths` wajib sama kapitalisasinya dengan nama direktori di disk. Default package
// menunjuk resource_path('js/pages'), direktori proyek ini bernama resources/js/Pages.
// Di Windows keduanya sama-sama ketemu; di Linux (CI, produksi) yang kecil tidak, dan
// setiap assertInertia()->component() gagal dengan
// "Inertia page component file [X] does not exist.".

return [

    'pages' => [

        // Dipakai pemeriksaan saat render (bukan hanya tes): false berarti halaman
        // yang hilang baru terlihat sebagai blank screen di browser.
        'ensure_pages_exist' => false,

        'paths' => [
            resource_path('js/Pages'),
        ],

        'extensions' => [
            'js',
            'jsx',
            'svelte',
            'ts',
            'tsx',
            'vue',
        ],

    ],

];
