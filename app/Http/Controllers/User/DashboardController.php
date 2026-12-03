<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard user: paket yang layak ikut (akses aktif, jendela berjalan)
 * + riwayat grade. Menggantikan placeholder Route::inertia.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $now = now();

        $packages = $user->accessibleExamGroups()
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->where(fn ($q) => $q->whereNull('exam_group_users.expires_at')->orWhere('exam_group_users.expires_at', '>=', $now))
            ->orderBy('exam_groups.id')
            ->get()
            ->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->name,
                'duration_minutes' => $g->duration_minutes,
                'sections_count' => $g->exams()->count(),
                'url' => "/user/exam-groups/{$g->id}",
            ]);

        $grades = Grade::where('user_id', $user->id)->latest('id')->limit(10)->get()
            ->map(fn ($g) => [
                'id' => $g->id,
                'package' => $g->examGroup?->name,
                'status' => $g->status,
                'total_raw' => $g->total_raw,
                'verdict' => $g->verdict,
                'url' => $g->status === 'final' ? "/user/grades/{$g->id}" : null,
            ]);

        return Inertia::render('User/Dashboard', [
            'packages' => $packages,
            'grades' => $grades,
        ]);
    }
}
