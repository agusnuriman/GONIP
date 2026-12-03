<?php

namespace App\Http\Controllers\Admin;

use App\Models\PassingGrade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PassingGradeController
{
    public function index(): Response
    {
        return Inertia::render('Admin/PassingGrades/Index', [
            'grades' => PassingGrade::query()->orderByDesc('year')->orderBy('track')->get(),
        ]);
    }

    public function update(Request $request, PassingGrade $passingGrade): RedirectResponse
    {
        $data = $request->validate([
            'twk_min' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'tiu_min' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'tkp_min' => ['nullable', 'integer', 'min:0', 'max:1000'],
            // kolom NOT NULL — nullable di sini = 500 saat simpan
            'total_min' => ['required', 'integer', 'min:0', 'max:1000'],
            'source_rule' => ['nullable', 'string', 'max:255'],
        ]);

        $passingGrade->update($data);

        return back()->with('ok', 'Ambang batas diperbarui.');
    }
}
