<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\GradeAnswer;
use App\Models\GradeEvent;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

/**
 * exam-end: nilai massal dalam satu transaksi.
 * TWK/TIU: 5 per benar (spec: maks TWK 150 / TIU 175), salah/kosong 0.
 * TKP (MVP, disamakan CAT BKN pembulatan sederhana): 5 bila = key, selain itu 1;
 * kosong 0. — dicatat di README.
 * Snapshot soal per jawaban + snapshot ambang per grade: hasil final tetap
 * terbaca walau bank soal / ambang berubah setelah ujian.
 */
class GradingService
{
    private const VALID = ['A', 'B', 'C', 'D', 'E'];

    /** @param array<int|string, string> $answers question_id => huruf */
    public static function finish(Grade $g, array $answers): void
    {
        DB::transaction(function () use ($g, $answers) {
            // re-check ber-locks: dua submit paralel, yang kalah gagal, bukan menimpa
            $fresh = Grade::whereKey($g->getKey())->lockForUpdate()->firstOrFail();
            abort_if($fresh->status !== 'in_progress', 409, 'Sesi sudah ditutup.');
            // tolerance bisa habis setelah precheck controller: request lain menuliskan
            // locked_at di antara keduanya. Sesi terkunci hanya boleh dibuka admin.
            abort_if($fresh->isLocked(), 423, 'Sesi terkunci, hubungi admin.');

            $normalized = [];
            foreach ($answers as $qid => $value) {
                $value = is_string($value) ? strtoupper(trim($value)) : '';
                // di luar A–E diabaikan → soal dinilai kosong (Review Focus #1)
                if (in_array($value, self::VALID, true)) {
                    $normalized[(int) $qid] = $value;
                }
            }

            // Otoritas penilaian = seksi yang benar-benar sudah dilayani ke peserta ini
            // (sections_done ditulis SectionController saat seksi dibuka). Menerima ID
            // soal dari seksi yang belum pernah dibuka tidak lagi menghasilkan poin/baris.
            $servedSectionNos = $fresh->sections_done ?? [];
            $servedExamIds = $servedSectionNos === []
                ? collect()
                : $fresh->examGroup->exams()->whereIn('section_no', $servedSectionNos)->pluck('id');

            $questions = Question::whereIn('exam_id', $servedExamIds)
                ->where('status', 'published')
                ->with('lessonCategory')
                ->orderBy('id')
                ->get();

            $buckets = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
            $rows = [];
            foreach ($questions as $q) {
                $answer = $normalized[$q->id] ?? null;
                $correct = $answer !== null && $answer === $q->key;

                // Tulis massal sekali statement, bukan updateOrCreate per baris:
                // yang per baris membuka SELECT + INSERT + SAVEPOINT tiap soal, dan
                // savepoint itu penyebab paling mungkin gagal tulis di server dev.
                // Kolom json di-encode tangan karena upsert lewat query builder
                // tidak melewati cast model.
                $rows[] = [
                    'grade_id' => $fresh->id,
                    'question_id' => $q->id,
                    'answer' => $answer,
                    'is_correct' => $correct,
                    'question_snapshot' => json_encode([
                        'id' => $q->id,
                        'stem' => $q->stem,
                        'options' => $q->options,
                        'key' => $q->key,
                        'explanation' => $q->explanation,
                        'indikator' => $q->indikator,
                        'materi' => $q->materi,
                    ], JSON_UNESCAPED_UNICODE),
                ];

                $cat = strtoupper($q->lessonCategory?->name ?? '');
                if (! isset($buckets[$cat])) {
                    continue;
                }
                $buckets[$cat] += match (true) {
                    $cat === 'TKP' => $answer === null ? 0 : ($correct ? 5 : 1),
                    default => $correct ? 5 : 0,
                };
            }

            if ($rows !== []) {
                GradeAnswer::upsert(
                    $rows,
                    ['grade_id', 'question_id'],
                    ['answer', 'is_correct', 'question_snapshot'],
                );
            }

            $fresh->forceFill([
                'twk_raw' => $buckets['TWK'],
                'tiu_raw' => $buckets['TIU'],
                'tkp_raw' => $buckets['TKP'],
                'total_raw' => array_sum($buckets),
                'status' => 'final',
                'submitted_at' => now(),
            ])->save();

            $pg = VerdictService::thresholdFor($fresh);
            $fresh->forceFill(['threshold_snapshot' => $pg ? $pg->only(['twk_min', 'tiu_min', 'tkp_min', 'total_min']) : null])->save();

            $fresh->forceFill(['verdict' => VerdictService::assess($fresh)])->save();
            GradeEvent::record($fresh, 'submitted', [
                'answered' => count($normalized),
                'questions' => $questions->count(),
            ]);

            $g->forceFill($fresh->only(['twk_raw', 'tiu_raw', 'tkp_raw', 'total_raw', 'status', 'submitted_at', 'verdict', 'threshold_snapshot']))->syncOriginal();
        });
    }
}
