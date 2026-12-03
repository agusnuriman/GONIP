<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Impor bank soal dari CSV. Format kolom tetap (design §14):
 * materi,indikator,tingkat,tahun_acuan,type,stem,A,B,C,D,E,key,pembahasan
 *
 * Atomic: satu baris cacat -> seluruh file ditolak, nol insert.
 */
class QuestionCsvImporter
{
    private const COLUMNS = ['materi', 'indikator', 'tingkat', 'tahun_acuan', 'type', 'stem', 'A', 'B', 'C', 'D', 'E', 'key', 'pembahasan'];

    public static function import(string $path, Exam $exam, User $owner): ImportReport
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return new ImportReport(0, ['file tidak bisa dibaca']);
        }

        $errors = [];
        $pending = [];
        $line = 0;

        while (($data = fgetcsv($handle)) !== false) {
            $line++;

            if ($line === 1) {
                // Excel menyimpan CSV UTF-8 dengan BOM; buang sebelum bandingkan nama kolom.
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
                $header = array_map(fn ($v) => strtolower(trim(is_string($v) ? $v : '')), $data);

                // Nama DAN urutan dicek, bukan jumlahnya saja: header yang kolomnya
                // ditukar tetap 13 kolom tapi membuat kunci jawaban geser diam-diam.
                // Perbandingan tidak peka huruf: kolom opsi bernama A-E, penulis file
                // bisa saja mengetiknya a-e.
                if ($header !== array_map('strtolower', self::COLUMNS)) {
                    fclose($handle);

                    return new ImportReport(0, ['baris 1: header harus 13 kolom dengan nama dan urutan persis: '.implode(',', self::COLUMNS)]);
                }
                continue;
            }

            // lewati baris kosong total
            if (count($data) === 1 && trim((string) $data[0]) === '') {
                continue;
            }

            if (count($data) !== count(self::COLUMNS)) {
                $errors[] = "baris $line: jumlah kolom ".count($data).', harus 13';
                continue;
            }

            $row = array_combine(self::COLUMNS, array_map(
                fn ($v) => is_string($v) ? trim($v) : (string) $v,
                $data
            ));

            $rowErrors = self::validateRow($row);
            if ($rowErrors !== []) {
                foreach ($rowErrors as $message) {
                    $errors[] = "baris $line: $message";
                }
                continue;
            }

            $pending[] = $row;
        }
        fclose($handle);

        if ($errors !== []) {
            return new ImportReport(0, $errors);
        }

        $imported = DB::transaction(function () use ($pending, $exam, $owner) {
            foreach ($pending as $row) {
                Question::create([
                    'exam_id' => $exam->id,
                    'lesson_category_id' => $exam->lesson_category_id,
                    'materi' => $row['materi'] !== '' ? $row['materi'] : null,
                    'indikator' => $row['indikator'] !== '' ? $row['indikator'] : null,
                    'tingkat' => $row['tingkat'],
                    'tahun_acuan' => $row['tahun_acuan'] !== '' ? (int) $row['tahun_acuan'] : null,
                    'type' => $row['type'],
                    'status' => 'draft',
                    'stem' => $row['stem'],
                    'options' => array_combine(
                        ['A', 'B', 'C', 'D', 'E'],
                        [$row['A'], $row['B'], $row['C'], $row['D'], $row['E']],
                    ),
                    'key' => $row['key'],
                    'explanation' => $row['pembahasan'] !== '' ? $row['pembahasan'] : null,
                    'created_by' => $owner->id,
                ]);
            }

            $count = count($pending);
            $exam->update(['questions_count' => $exam->questions()->count()]);

            return $count;
        });

        return new ImportReport($imported);
    }

    /**
     * @param array<string,string> $row
     * @return array<int,string>
     */
    private static function validateRow(array $row): array
    {
        $errors = [];

        // Byte non-UTF-8 (file CSV ber-encoding CP-1252) lolos ke database lalu membuat
        // json_encode respons Inertia menghasilkan null. Ditolak di sini, sekali per baris.
        foreach ($row as $kolom => $nilai) {
            if (! mb_check_encoding($nilai, 'UTF-8')) {
                return ["kolom $kolom bukan UTF-8, simpan file sebagai CSV UTF-8"];
            }
        }

        if (mb_strlen($row['materi']) > 255) {
            $errors[] = 'materi lebih dari 255 karakter';
        }

        if (mb_strlen($row['indikator']) > 255) {
            $errors[] = 'indikator lebih dari 255 karakter';
        }

        if (! in_array($row['tingkat'], ['sedang', 'tinggi'], true)) {
            $errors[] = "tingkat harus sedang/tinggi, dapat '{$row['tingkat']}'";
        }

        if (! in_array($row['type'], ['pc'], true)) {
            $errors[] = "type harus pc (pilihan kompleks), dapat '{$row['type']}'";
        }

        if (! in_array($row['key'], ['A', 'B', 'C', 'D', 'E'], true)) {
            $errors[] = "kunci jawaban harus A-E, dapat '{$row['key']}'";
        }

        foreach (['A', 'B', 'C', 'D', 'E'] as $letter) {
            if ($row[$letter] === '') {
                $errors[] = "opsi $letter kosong";
            }
        }

        if ($row['stem'] === '') {
            $errors[] = 'stem kosong';
        } elseif (mb_strlen($row['stem']) > 1000) {
            $errors[] = 'stem lebih dari 1000 karakter';
        }

        if ($row['tahun_acuan'] !== '' && ! preg_match('/^\d{4}$/', $row['tahun_acuan'])) {
            $errors[] = "tahun_acuan harus 4 digit, dapat '{$row['tahun_acuan']}'";
        }

        return $errors;
    }
}
