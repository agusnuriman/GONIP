<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Illuminate\Http\RedirectResponse;

/**
 * Satu-satunya jalur pelepas kunci sesi. Route ini tadinya ditulis sebagai closure
 * di web.php, sehingga operasi tulis pembuka kunci berada di luar controller tempat
 * semua kendali admin lain ditempatkan. Closure lain yang memegang operasi tulis
 * (logout) menyusul dipindahkan ke controller yang sama setelahnya.
 */
class ReleaseGradeController extends Controller
{
    public function __invoke(Grade $grade): RedirectResponse
    {
        $grade->release();

        return back();
    }
}
