<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamGroup;
use App\Services\ExamAccess;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman detail paket (GET /user/exam-groups/{examGroup}): prop examGroup
 * yang dibaca Pages/Exam/Show.vue — dulu route inertial tanpa prop → halaman crash.
 */
class ShowController extends Controller
{
    public function __invoke(Request $request, ExamGroup $examGroup): Response
    {
        ExamAccess::assertUsable($request->user(), $examGroup);

        return Inertia::render('Exam/Show', [
            'examGroup' => [
                'name' => $examGroup->name,
                'duration_minutes' => $examGroup->duration_minutes,
                'tolerance_max' => $examGroup->tolerance_max,
                'exams' => $examGroup->exams()
                    ->orderBy('section_no')
                    ->get(['id', 'title', 'section_no', 'questions_count'])
                    ->map(fn ($e) => [
                        'id' => $e->id,
                        'title' => $e->title,
                        'section_no' => $e->section_no,
                        'questions_count' => $e->questions_count,
                    ]),
            ],
        ]);
    }
}
