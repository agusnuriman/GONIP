<?php

namespace App\Http\Controllers\Admin;

use App\Models\ExamGroup;
use App\Models\Grade;
use App\Models\LessonCategory;
use App\Models\PassingGrade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExamGroupController
{
    public function index(): Response
    {
        return Inertia::render('Admin/ExamGroups/Index', [
            'groups' => ExamGroup::query()
                ->with(['lessonCategory:id,name', 'activePassingGrade:id,year,track', 'exams:id,exam_group_id,title,questions_count'])
                ->orderBy('id')
                ->get(),
            'passingGrades' => PassingGrade::query()->orderByDesc('year')->get(['id', 'year', 'track']),
            'lessonCategories' => LessonCategory::query()->orderBy('name')->get(['id', 'name']),
            // Sesi yang kuncinya menunggu tindakan admin. Tanpa daftar ini tombol rilis
            // tidak punya tempat dan peserta terkunci tidak punya jalan keluar.
            'lockedGrades' => Grade::query()
                ->with(['user:id,name', 'examGroup:id,name'])
                ->whereNotNull('locked_at')
                ->where('status', 'in_progress')
                ->latest('locked_at')
                ->limit(50)
                ->get()
                ->map(fn (Grade $g) => [
                    'id' => $g->id,
                    'user_name' => $g->user?->name ?? '(anggota terhapus)',
                    'group_name' => $g->examGroup?->name ?? '—',
                    'section' => $g->current_section,
                    'locked_at' => $g->locked_at?->toDateTimeString(),
                ]),
        ]);
    }

    public function update(Request $request, ExamGroup $examGroup): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'tolerance_max' => ['required', 'integer', 'min:0', 'max:30'],
            'shop_visible' => ['required', 'boolean'],
            'active_passing_grade_id' => ['nullable', 'exists:passing_grades,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $examGroup->update($data);

        return back()->with('ok', 'Paket ujian diperbarui.');
    }
}
