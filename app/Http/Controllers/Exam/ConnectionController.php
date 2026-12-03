<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * Target heartbeat koneksi client — public, murah, throttle di route.
 */
class ConnectionController extends Controller
{
    public function __invoke(): Response
    {
        return response('ok', 200, ['Content-Type' => 'text/plain']);
    }
}
