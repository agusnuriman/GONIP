<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Grade;
use App\Services\ExamAccess;
use App\Services\GradingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * exam-end: submit massal. Layar hasil pindah ke Grade\ReviewController (Task 9).
 * Grace sama dengan ExpireGrades scheduler, lewat ExamAccess::GRACE_SECONDS.
 */
class EndController extends Controller
{
    public function store(Request $request, Exam $exam, Grade $grade): RedirectResponse
    {
        // kepemilikan dulu — lock tidak boleh jadi oracle kepemilikan
        abort_unless($grade->user_id === $request->user()->id, 403);
        // helper expiry menyinkronkan $grade dengan baris terkini, jadi cek status
        // sesudahnya; grace 90s sudah termasuk di dalamnya (ExamAccess::GRACE_SECONDS).
        ExamAccess::expireIfPastDeadline($grade); // Review Focus #6
        if ($grade->status !== 'in_progress') {
            abort(409, $grade->submitted_at ? 'Sesi sudah ditutup.' : 'Waktu ujian habis.');
        }
        abort_if($grade->isLocked(), 423, 'Sesi terkunci, hubungi admin.');

        $data = $request->validate([
            'answers' => ['present', 'array', 'max:110'],
            'answers.*' => ['nullable', 'string', 'max:1'],
        ]);

        GradingService::finish($grade, $data['answers'] ?? []);

        return redirect("/user/grades/{$grade->id}");
    }
}
