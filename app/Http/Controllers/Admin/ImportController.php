<?php

namespace App\Http\Controllers\Admin;

use App\Models\Exam;
use App\Services\QuestionCsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImportController
{
    public function form(Request $request): Response
    {
        return Inertia::render('Admin/Import/Form', [
            'exams' => Exam::query()->with('examGroup:id,name')->orderBy('id')->get(['id', 'title', 'exam_group_id']),
            'defaultExamId' => $request->integer('exam_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'exam_id' => ['required', 'exists:exams,id'],
        ]);

        $exam = Exam::findOrFail($data['exam_id']);
        $report = QuestionCsvImporter::import($data['file']->getPathname(), $exam, $request->user());

        if ($report->imported === 0) {
            return back()->withErrors(['file' => $report->errors])->with('import_failed', $report->errors);
        }

        return redirect('/admin/questions?exam_id='.$exam->id)
            ->with('ok', "Import berhasil: {$report->imported} soal masuk sebagai draft.");
    }
}
