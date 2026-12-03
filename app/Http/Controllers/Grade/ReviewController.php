<?php

namespace App\Http\Controllers\Grade;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\GradeAnswer;
use App\Services\VerdictService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Layar hasil (Grade/Show) dan review per soal (Grade/Review).
 * Review hanya untuk grade final; bukan punya user → 403.
 * Sumber baca = snapshot saat grading (threshold_snapshot / question_snapshot),
 * supaya edit bank soal & ambang setelah ujian tidak menulis ulang sejarah.
 */
class ReviewController extends Controller
{
    public function show(Request $request, Grade $grade): Response
    {
        abort_unless($grade->user_id === $request->user()->id, 403);

        $pg = $grade->threshold_snapshot
            ? (object) $grade->threshold_snapshot
            : VerdictService::thresholdFor($grade);
        $components = collect([
            ['name' => 'TWK', 'score' => $grade->twk_raw, 'min' => $pg?->twk_min],
            ['name' => 'TIU', 'score' => $grade->tiu_raw, 'min' => $pg?->tiu_min],
            ['name' => 'TKP', 'score' => $grade->tkp_raw, 'min' => $pg?->tkp_min],
            ['name' => 'KUMULATIF', 'score' => $grade->total_raw, 'min' => $pg?->total_min],
        ])->map(fn (array $c) => $c + [
            'pass' => $pg === null ? null : ($c['min'] === null ? true : $c['score'] >= $c['min']),
        ])->all();

        $final = $grade->status === 'final';

        return Inertia::render('Grade/Show', [
            'grade' => $grade->only([
                'id', 'status', 'verdict', 'tolerance_left', 'started_at', 'submitted_at',
            ]),
            'examGroup' => $grade->examGroup?->only(['id', 'name']),
            'components' => $components,
            'verdict' => $grade->verdict,
            'timeUsedSeconds' => $grade->started_at && $grade->submitted_at
                ? $grade->started_at->diffInSeconds($grade->submitted_at)
                : null,
            'review_url' => $final ? "/user/grades/{$grade->id}/questions" : null,
            'pdf_url' => $final ? "/user/grades/{$grade->id}/download-pdf" : null,
            'ranking_url' => $grade->exam_group_id
                ? "/user/exam-groups/{$grade->exam_group_id}/ranking"
                : null,
        ]);
    }

    public function questions(Request $request, Grade $grade): Response
    {
        abort_unless($grade->user_id === $request->user()->id, 403);
        abort_unless($grade->status === 'final', 403);

        $questions = $grade->gradeAnswers()
            ->orderBy('question_id')
            ->paginate(20)
            ->through(function (GradeAnswer $a) {
                $snap = $a->question_snapshot ?? (object) [
                    'id' => $a->question_id,
                    'stem' => $a->question?->stem,
                    'options' => $a->question?->options,
                    'key' => $a->question?->key,
                    'explanation' => $a->question?->explanation,
                    'indikator' => $a->question?->indikator,
                ];
                $s = is_array($snap) ? (object) $snap : $snap;

                return [
                    'id' => $s->id ?? $a->question_id,
                    'stem' => $s->stem ?? null,
                    'options' => $s->options ?? [],
                    'key' => $s->key ?? null,
                    'explanation' => $s->explanation ?? null,
                    'indikator' => $s->indikator ?? null,
                    'answer' => $a->answer,
                    'is_correct' => (bool) $a->is_correct,
                ];
            });

        return Inertia::render('Grade/Review', [
            'grade' => $grade->only(['id', 'total_raw', 'verdict']),
            'questions' => $questions,
        ]);
    }
}
