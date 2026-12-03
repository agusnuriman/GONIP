<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamGroup;
use App\Models\Grade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Polling client saat layar locked: status rilis dibaca, unlock hanya
 * lewat Grade::release() oleh admin.
 */
class UnblockedController extends Controller
{
    public function __invoke(Request $request, ExamGroup $examGroup, Grade $grade): JsonResponse
    {
        abort_unless($grade->user_id === $request->user()->id, 403);

        return response()->json(['unlocked' => ! $grade->isLocked()]);
    }
}
