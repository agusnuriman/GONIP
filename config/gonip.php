<?php

return [
    // Toko paket: false = pintu jual-beli tertutup (dibaca via Setting::get('shop_open')).
    'shop_open' => env('GONIP_SHOP_OPEN', false),

    // Alamat proxy (nginx / CDN / load balancer) yang boleh dipercaya header
    // X-Forwarded-*. Kosong = tidak ada, tepat untuk dev yang diakses langsung.
    // Jangan isi '*': dengan semua proxy dipercaya, client bisa mengarang alamat
    // aslinya sendiri dan rate limit login per IP jadi tidak berarti.
    'trusted_proxies' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('TRUSTED_PROXIES', '')),
    ))),
];
