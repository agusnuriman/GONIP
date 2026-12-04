<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Illuminate\Http\RedirectResponse;

/**
 * Satu-satunya jalur pelepas kunci sesi. Route ini tadinya satu-satunya yang
 * berupa closure di web.php, sehingga operasi tulis pembuka kunci berada di luar
 * controller tempat semua kendali admin lain ditempatkan.
 */
class ReleaseGradeController extends Controller
{
    public function __invoke(Grade $grade): RedirectResponse
    {
        $grade->release();

        return back();
    }
}
