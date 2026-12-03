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
        abort_if($grade->status !== 'in_progress', 422);
        ExamAccess::expireIfPastDeadline($grade); // Review Focus #6
        abort_if($grade->isLocked(), 422);
        abort_unless(ToleranceWindow::allow($grade), 422);

        $grade->forceFill(['tolerance_left' => max(0, $grade->tolerance_left - 1)])
            ->save();

        $locked = false;
        if ($grade->tolerance_left === 0) {
            $grade->forceFill(['locked_at' => now()])->save();
            GradeEvent::record($grade, 'locked');
            $locked = true;
        }

        return response()->json([
            'tolerance_left' => $grade->tolerance_left,
            'locked' => $locked,
        ]);
    }
}
