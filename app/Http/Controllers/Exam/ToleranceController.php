<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\GradeEvent;
use App\Services\ExamAccess;
use App\Services\ToleranceWindow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * heartbeat client tiap pindah sesi: konsumsi 1 tolerance.
 * JSON murni (fetch keepalive), bukan Inertia.
 */
class ToleranceController extends Controller
{
    public function __invoke(Request $request, Exam $exam, Grade $grade): JsonResponse
    {
        $user = $request->user();
        abort_unless($grade->user_id === $user->id, 422);
        // status diperiksa setelah helper expiry: sesi yang baru saja ditutup
        // tidak boleh masih memakan tolerance.
        ExamAccess::expireIfPastDeadline($grade); // Review Focus #6
        abort_if($grade->status !== 'in_progress', 422);
        abort_if($grade->isLocked(), 422);
        abort_unless(ToleranceWindow::allow($grade), 422);

        // pengurangan di sisi database, bukan arithmetic atas nilai yang tadi dibaca:
        // dua request paralel tidak boleh memakan satu slot tolerance.
        Grade::whereKey($grade->getKey())->where('tolerance_left', '>', 0)->decrement('tolerance_left');
        $grade->refresh();

        $locked = false;
        if ($grade->tolerance_left === 0) {
            // bersyarat pada locked_at kosong supaya event 'locked' tidak tercatat dua kali
            $sealed = Grade::whereKey($grade->getKey())->whereNull('locked_at')->update(['locked_at' => now()]);
            $grade->refresh();
            if ($sealed === 1) {
                GradeEvent::record($grade, 'locked');
            }
            $locked = true;
        }

        return response()->json([
            'tolerance_left' => $grade->tolerance_left,
            'locked' => $locked,
        ]);
    }
}
