<?php

namespace App\Http\Controllers\Grade;

use App\Http\Controllers\Controller;
use App\Models\ExamGroup;
use App\Models\Grade;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Peringkat top 50 grade final dalam paket. Tie-break KepmenPANRB:
 * total desc, lalu TKP, TIU, TWK. User lain dianonimkan ke inisial.
 */
class RankController extends Controller
{
    public function __invoke(Request $request, ExamGroup $examGroup): Response
    {
        $userId = $request->user()->id;

        $grades = Grade::where('exam_group_id', $examGroup->id)
            ->where('status', 'final')
            ->orderByDesc('total_raw')
            ->orderByDesc('tkp_raw')
            ->orderByDesc('tiu_raw')
            ->orderByDesc('twk_raw')
            ->with('user:id,name')
            ->limit(50)
            ->get();

        $rows = $grades->values()->map(function (Grade $g, int $i) use ($userId) {
            $mine = $g->user_id === $userId;

            return [
                'position' => $i + 1,
                'grade_id' => $g->id,
                'name' => $mine ? $g->user?->name : self::initial($g->user?->name),
                'mine' => $mine,
                'twk_raw' => $g->twk_raw,
                'tiu_raw' => $g->tiu_raw,
                'tkp_raw' => $g->tkp_raw,
                'total_raw' => $g->total_raw,
                'grade_url' => $mine ? "/user/grades/{$g->id}" : null,
            ];
        });

        return Inertia::render('Grade/Ranking', [
            'examGroup' => $examGroup->only(['id', 'name']),
            'rows' => $rows,
        ]);
    }

    /** "Halo Dunia" → "H." — satu inisial kapital + titik. */
    private static function initial(?string $name): string
    {
        return mb_strtoupper(mb_substr(trim($name ?? '?'), 0, 1)).'.';
    }
}
