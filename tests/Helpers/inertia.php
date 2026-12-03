<?php

/** Props halaman Inertia dari respons HTML (Inertia v2: script data-page). */
function inertiaProps(\Illuminate\Testing\TestResponse $r): array
{
    preg_match('/<script data-page="app" type="application\/json">(.*?)<\/script>/s', $r->getContent(), $m);

    return json_decode($m[1] ?? '{}', true)['props'] ?? [];
}
