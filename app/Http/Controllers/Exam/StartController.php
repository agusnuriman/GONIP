<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamGroup;
use App\Models\Grade;
use App\Services\ExamAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StartController extends Controller
{
    /** Mulai sesi: satu grade in_progress per klik start, redirect ke seksi pertama. */
    public function __invoke(Request $request, ExamGroup $examGroup): RedirectResponse
    {
        $user = $request->user();
        ExamAccess::assertUsable($user, $examGroup);

        $firstExam = $examGroup->exams()->orderBy('section_no')->first();
        abort_if(! $firstExam, 404, 'Paket belum punya seksi soal.');

        $grade = Grade::create([
            'exam_group_id' => $examGroup->id,
            'user_id' => $user->id,
            'exam_id' => $firstExam->id,
            'status' => 'in_progress',
            'started_at' => now(),
            'deadline_at' => now()->addMinutes($examGroup->duration_minutes),
            'tolerance_left' => $examGroup->tolerance_max,
            'current_section' => 0,
            'sections_done' => [],
        ]);

        $next = route('exam.section', ['exam' => $firstExam->id, 'grade' => $grade->id, 'n' => 1], false);

        return redirect($next.'?nextsection=1');
    }
}
