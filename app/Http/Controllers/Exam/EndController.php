<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Grade;
use App\Services\GradingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * exam-end: submit massal. Layar hasil pindah ke Grade\ReviewController (Task 9).
 * Grace 90s sama dg expiry scheduler.
 */
class EndController extends Controller
{
    private const GRACE_SECONDS = 90;

    public function store(Request $request, Exam $exam, Grade $grade): RedirectResponse
    {
        abort_if($grade->isLocked(), 423, 'Sesi terkunci, hubungi admin.');
        abort_unless($grade->user_id === $request->user()->id, 403);
        abort_if($grade->status !== 'in_progress', 409, 'Sesi sudah ditutup.');
        if ($grade->deadline_at && now()->gt($grade->deadline_at->addSeconds(self::GRACE_SECONDS))) {
            abort(409, 'Waktu ujian habis.');
        }

        $data = $request->validate([
            'answers' => ['present', 'array', 'max:110'],
            'answers.*' => ['nullable', 'string', 'max:1'],
        ]);

        GradingService::finish($grade, $data['answers'] ?? []);

        return redirect("/user/grades/{$grade->id}");
    }
}
