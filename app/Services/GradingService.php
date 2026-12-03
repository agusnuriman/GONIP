<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\GradeAnswer;
use App\Models\GradeEvent;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

/**
 * exam-end: nilai massal dalam satu transaksi.
 * TWK/TIU: 1 per benar, salah/kosong 0.
 * TKP (MVP, disamakan CAT BKN pembulatan sederhana): 5 bila = key, selain itu 1;
 * kosong 0. — dicatat di README.
 */
class GradingService
{
    private const VALID = ['A', 'B', 'C', 'D', 'E'];

    /** @param array<int|string, string> $answers question_id => huruf */
    public static function finish(Grade $g, array $answers): void
    {
        DB::transaction(function () use ($g, $answers) {
            $normalized = [];
            foreach ($answers as $qid => $value) {
                $value = is_string($value) ? strtoupper(trim($value)) : '';
                // di luar A–E diabaikan → soal dinilai kosong (Review Focus #1)
                if (in_array($value, self::VALID, true)) {
                    $normalized[(int) $qid] = $value;
                }
            }

            $questions = Question::whereIn('exam_id', $g->examGroup->exams()->pluck('id'))
                ->where('status', 'published')
                ->with('lessonCategory')
                ->orderBy('id')
                ->get();

            $buckets = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
            foreach ($questions as $q) {
                $answer = $normalized[$q->id] ?? null;
                $correct = $answer !== null && $answer === $q->key;

                GradeAnswer::updateOrCreate(
                    ['grade_id' => $g->id, 'question_id' => $q->id],
                    ['answer' => $answer, 'is_correct' => $correct],
                );

                $cat = strtoupper($q->lessonCategory?->name ?? '');
                if (! isset($buckets[$cat])) {
                    continue;
                }
                $buckets[$cat] += match (true) {
                    $cat === 'TKP' => $answer === null ? 0 : ($correct ? 5 : 1),
                    default => $correct ? 1 : 0,
                };
            }

            $g->forceFill([
                'twk_raw' => $buckets['TWK'],
                'tiu_raw' => $buckets['TIU'],
                'tkp_raw' => $buckets['TKP'],
                'total_raw' => array_sum($buckets),
                'status' => 'final',
                'submitted_at' => now(),
            ])->save();

            $g->forceFill(['verdict' => VerdictService::assess($g)])->save();
            GradeEvent::record($g, 'submitted', [
                'answered' => count($normalized),
                'questions' => $questions->count(),
            ]);
        });
    }
}
