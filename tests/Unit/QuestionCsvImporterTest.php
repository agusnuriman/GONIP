<?php

use App\Models\Exam;
use App\Models\Question;
use App\Models\User;
use App\Services\QuestionCsvImporter;

function csvPath(string $body): string
{
    $path = tempnam(sys_get_temp_dir(), 'q').'.csv';
    file_put_contents($path, $body);

    return $path;
}

$header = "materi,indikator,tingkat,tahun_acuan,type,stem,A,B,C,D,E,key,pembahasan\n";
$rowOk = fn (int $n) => "Silogisme,TIU-PL:$n premis,sedang,2024,pc,Teks $n,1,2,3,4,5,B,Psi\n";

it('rejects the whole file when one row has key outside A-E', function () use ($header) {
    $exam = Exam::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $csv = csvPath($header
        ."Silogisme,TIU-PL:2 premis,sedang,2024,pc,Teks,1,2,3,4,5,H,Psi\n");

    $report = QuestionCsvImporter::import($csv, $exam, $admin);

    expect($report->imported)->toBe(0)
        ->and($report->errors[0])->toContain('baris 2');
    expect(Question::count())->toBe(0);
});

it('imports valid rows as draft questions bound to the exam section', function () use ($header, $rowOk) {
    $exam = Exam::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $csv = csvPath($header.$rowOk(1).$rowOk(2).$rowOk(3));

    $report = QuestionCsvImporter::import($csv, $exam, $admin);

    expect($report->imported)->toBe(3)->and($report->errors)->toBe([]);

    $q = Question::where('exam_id', $exam->id)->first();
    expect($q->status)->toBe('draft')
        ->and($q->key)->toBe('B')
        ->and($q->options)->toHaveKey('A')
        ->and($q->options['E'])->toBe('5')
        ->and($q->tahun_acuan)->toBe(2024)
        ->and($q->created_by)->toBe($admin->id)
        ->and($q->lesson_category_id)->toBe($exam->lesson_category_id);
});

it('collects every row error, not just the first', function ($extra, $fragment) use ($header, $rowOk) {
    $exam = Exam::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $report = QuestionCsvImporter::import(csvPath($header.$rowOk(1).$extra), $exam, $admin);

    expect($report->imported)->toBe(0)
        ->and($report->errors[0])->toContain($fragment);
})->with([
    ['Salah,TIU-PL,x,tinggi-menengah,pc,Teks,1,2,3,4,5,B,Psi', 'baris 3'],   // tingkat invalid
    ['Salah,,sedang,2024,pc,'.str_repeat('a', 1001).',1,2,3,4,5,B,Psi', 'baris 3'], // stem kepanjangan
]);
