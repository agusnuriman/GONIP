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

// Review utuh 2026-12-03: importer cuma mengecek JUMLAH kolom header, jadi file
// yang kolomnya ditukar tetap masuk dengan kunci jawaban geser, dan byte non-UTF-8
// lolos ke database lalu merusak respons JSON. Ketiganya dikunci di sini.
it('menolak header yang kolomnya ditukar walau jumlahnya tetap 13', function () use ($rowOk) {
    $exam = Exam::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $swapped = "indikator,materi,tingkat,tahun_acuan,type,stem,A,B,C,D,E,key,pembahasan\n";
    $report = QuestionCsvImporter::import(csvPath($swapped.$rowOk(1)), $exam, $admin);

    expect($report->imported)->toBe(0)
        ->and($report->errors[0])->toContain('header');
    expect(Question::count())->toBe(0);
});

it('tetap menerima header yang benar tapi diawali BOM', function () use ($header, $rowOk) {
    // Excel menyimpan CSV UTF-8 dengan BOM; penamaan header tidak boleh gagal karena itu.
    $exam = Exam::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $report = QuestionCsvImporter::import(csvPath("\xEF\xBB\xBF".$header.$rowOk(1)), $exam, $admin);

    expect($report->errors)->toBe([])->and($report->imported)->toBe(1);
});

it('menolak baris yang byte-nya bukan UTF-8', function () use ($header) {
    $exam = Exam::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    // \xC3\28 = awalan UTF-8 dua byte diikuti byte yang bukan kelanjutannya (typical CP-1252)
    $report = QuestionCsvImporter::import(
        csvPath($header."Silogisme,,sedang,2024,pc,Teks \xC3\x28,1,2,3,4,5,B,Psi\n"),
        $exam,
        $admin
    );

    expect($report->imported)->toBe(0)
        ->and($report->errors[0])->toContain('UTF-8');
    expect(Question::count())->toBe(0);
});

it('menolak materi yang lebih dari 255 karakter', function () use ($header) {
    // kolomnya VARCHAR(255): di SQLite lolos diam-diam, di MySQL strict file gagal insert
    // di tengah transaksi — lebih baik ditolak saat validasi.
    $exam = Exam::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $report = QuestionCsvImporter::import(
        csvPath($header.str_repeat('m', 256).',,sedang,2024,pc,Teks,1,2,3,4,5,B,Psi'),
        $exam,
        $admin
    );

    expect($report->imported)->toBe(0)->and($report->errors[0])->toContain('materi');
    expect(Question::count())->toBe(0);
});

it('tetap menerima materi 255 karakter pas', function () use ($header) {
    $exam = Exam::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $report = QuestionCsvImporter::import(
        csvPath($header.str_repeat('m', 255).',,sedang,2024,pc,Teks,1,2,3,4,5,B,Psi'),
        $exam,
        $admin
    );

    expect($report->errors)->toBe([])->and($report->imported)->toBe(1);
});
