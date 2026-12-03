<?php

namespace App\Http\Controllers\Admin;

use App\Models\Exam;
use App\Models\Grade;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuestionController
{
    public function index(Request $request): Response
    {
        $questions = Question::query()
            ->with(['exam:id,title,exam_group_id', 'lessonCategory:id,name'])
            ->when($request->integer('exam_id'), fn ($q, $id) => $q->where('exam_id', $id))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/Questions/Index', [
            'questions' => $questions,
            'exams' => Exam::query()->with('examGroup:id,name')->orderBy('id')->get(['id', 'title', 'exam_group_id']),
            'filters' => ['exam_id' => $request->integer('exam_id') ?: null],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $exam = Exam::findOrFail($data['exam_id']);
        Question::create($data + [
            'lesson_category_id' => $exam->lesson_category_id,
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);
        $exam->update(['questions_count' => $exam->questions()->count()]);

        return redirect('/admin/questions')->with('ok', 'Soal tersimpan (draft).');
    }

    public function edit(Question $question): Response
    {
        return Inertia::render('Admin/Questions/Edit', [
            'question' => $question->load('exam.examGroup:id,name'),
            'exams' => Exam::query()->with('examGroup:id,name')->orderBy('id')->get(['id', 'title', 'exam_group_id']),
        ]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $this->guardBankQuiet($question->exam);
        $data = $this->validated($request);
        unset($data['exam_id']);

        $question->update($data);

        return redirect('/admin/questions')->with('ok', 'Soal diperbarui.');
    }

    /** Publish/unpublish — tanpa jalur ini hasil import & create draft tak pernah tampil di ujian. */
    public function status(Request $request, Question $question): RedirectResponse
    {
        $this->guardBankQuiet($question->exam);
        $data = $request->validate(['status' => ['required', 'in:draft,published']]);

        $question->update($data);

        return back()->with('ok', $data['status'] === 'published' ? 'Soal dipublikasikan.' : 'Soal kembali draft.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $exam = $question->exam;
        $this->guardBankQuiet($exam);
        $question->delete();
        if ($exam) {
            $exam->update(['questions_count' => $exam->questions()->count()]);
        }

        return back()->with('ok', 'Soal dihapus (soft delete).');
    }

    /**
     * Bank soal paket yang sedang dipakai peserta tidak boleh berubah.
     *
     * GradingService membaca ulang soal published pada saat sesi ditutup, jadi ubah kunci,
     * lepas publish, atau hapus di tengah ujian menghasilkan nilai atas soal yang tidak
     * pernah dilihat peserta. Draft baru boleh dibuat (tetap draft sampai ada jeda).
     */
    private function guardBankQuiet(?Exam $exam): void
    {
        if (! $exam) {
            return;
        }

        $open = Grade::where('exam_group_id', $exam->exam_group_id)
            ->where('status', 'in_progress')
            ->count();

        abort_if(
            $open > 0,
            409,
            "Paket ini punya $open sesi ujian berjalan. Tunggu sesi selesai atau kedaluwarsa (php artisan grades:expire) sebelum mengubah bank soal.",
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'exam_id' => ['required', 'exists:exams,id'],
            'materi' => ['nullable', 'string', 'max:255'],
            'indikator' => ['nullable', 'string', 'max:255'],
            'tingkat' => ['required', 'in:sedang,tinggi'],
            'tahun_acuan' => ['nullable', 'integer', 'digits:4'],
            'type' => ['required', 'in:pc'],
            'stem' => ['required', 'string', 'max:1000'],
            'options' => ['required', 'array'],
            'options.A' => ['required', 'string'],
            'options.B' => ['required', 'string'],
            'options.C' => ['required', 'string'],
            'options.D' => ['required', 'string'],
            'options.E' => ['required', 'string'],
            'key' => ['required', 'in:A,B,C,D,E'],
            'explanation' => ['nullable', 'string'],
        ]);
    }
}
