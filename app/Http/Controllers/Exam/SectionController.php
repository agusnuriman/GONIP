<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionPayload;
use App\Models\Exam;
use App\Models\Grade;
use App\Services\ExamAccess;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SectionController extends Controller
{
    /**
     * Streaming seksi: hanya n == current_section + 1 yang layan (maju satu-satu),
     * lompat/ulang = 403. Seksi di-seal saat dilayani.
     */
    public function show(Request $request, Exam $exam, Grade $grade, int $n): Response
    {
        $user = $request->user();
        abort_if($grade->isLocked(), 423, 'Sesi terkunci, hubungi admin.');
        abort_unless($grade->user_id === $user->id, 403);
        abort_if($grade->status !== 'in_progress', 403, 'Sesi sudah ditutup.');
        ExamAccess::assertUsable($user, $grade->examGroup);

        $group = $grade->examGroup;
        abort_unless($group->id === $exam->exam_group_id, 403);

        $total = $group->exams()->count();
        // di luar rentang seksi atau sudah di-seal = ditolak, bukan "tidak ditemukan"
        abort_if($n < 1 || $n > $total || in_array($n, $grade->sections_done ?? [], true), 403, 'Seksi tidak ada atau sudah ditutup.');

        // sumber kebenaran seksi: exam_group + section_no, bukan exam di URL
        $current = $group->exams()->where('section_no', $n)->first();
        abort_if(! $current, 404, 'Seksi tidak ada.');
        abort_if($n !== $grade->current_section + 1, 403, 'Seksi tidak bisa diakses lompat/ulang.');

        $grade->forceFill([
            'exam_id' => $current->id,
            'current_section' => $n,
            'sections_done' => array_values([...($grade->sections_done ?? []), $n]),
        ])->save();

        $questions = $current->questions()
            ->where('status', 'published')
            ->orderBy('id')
            ->get()
            ->map(fn ($q) => QuestionPayload::for($q))
            ->all();

        $nextSectionUrl = null;
        if ($n < $total) {
            $next = route('exam.section', ['exam' => $current->id, 'grade' => $grade->id, 'n' => $n + 1], false);
            $nextSectionUrl = $next.'?nextsection=1';
        }

        return Inertia::render('Exam/Section', [
            'exam' => [
                'id' => $current->id,
                'title' => $current->title,
                'section_no' => $current->section_no,
                'lesson_category' => $current->lessonCategory?->name,
            ],
            'grade' => [
                'id' => $grade->id,
                'exam_group_id' => $grade->exam_group_id,
                'tolerance_left' => $grade->tolerance_left,
                'deadline_at' => $grade->deadline_at?->toIso8601String(),
                'current_section' => $grade->current_section,
            ],
            'questions' => $questions,
            'nextSectionUrl' => $nextSectionUrl,
        ]);
    }
}
