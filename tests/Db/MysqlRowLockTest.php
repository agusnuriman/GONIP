<?php

use App\Models\Grade;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

// Klaim GradingService "dua submit paralel, yang kalah gagal, bukan menimpa"
// cuma benar kalau row lock sungguhan ada. sqlite tidak mengenal FOR UPDATE:
// grammar-nya tidak mengeluarkan clause apa pun, jadi dua request paralel pada
// dev tidak pernah saling tunggu. Tes ini menaruh bukti itu di MySQL, dan CI
// satu-satunya tempat ia berjalan (Herd Free tidak punya server MySQL lokal).

it('hanya mengeluarkan clause for update pada driver yang mengenalnya', function () {
    $sql = Grade::query()->whereKey(1)->lockForUpdate()->toSql();

    if (DB::connection()->getDriverName() === 'mysql') {
        expect($sql)->toContain('for update');
    } else {
        // bukti bahwa suite sqlite tidak bisa membuktikan guard submit paralel
        expect($sql)->not->toContain('for update');
    }
});

it('menahan koneksi kedua pada baris yang dikunci sampai lock wait timeout', function () {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Row lock hanya ada di MySQL; sqlite melewati lockForUpdate.');
    }

    // koneksi kedua = request kedua pada php-fpm, transaksi sendiri, sendirian
    config()->set('database.connections.mysql_secondary', config('database.connections.mysql'));
    $writer = DB::connection('mysql');
    $reader = DB::connection('mysql_secondary');

    try {
        $writer->statement('drop table if exists gonip_lock_probe');
        $writer->statement('create table gonip_lock_probe (id int primary key, status varchar(20)) engine = InnoDB');
        $writer->statement("insert into gonip_lock_probe values (1, 'in_progress')");

        // sesi kedua berhenti menunggu setelah 1 detik, bukan menggantung sampai job habis
        $reader->statement('set session innodb_lock_wait_timeout = 1');

        $writer->beginTransaction();
        $writer->selectOne('select id from gonip_lock_probe where id = 1 for update');

        $error = null;
        try {
            $reader->selectOne('select id from gonip_lock_probe where id = 1 for update');
        } catch (QueryException $e) {
            $error = $e;
        }
        $writer->commit();

        // 1205 = ER_LOCK_WAIT_TIMEOUT: pemanggil kedua kalah, persis yang dipakai
        // guard GradingService supaya tidak menimpa hasil pemanggil pertama
        expect($error)->not->toBeNull()
            ->and((int) ($error->errorInfo[1] ?? 0))->toBe(1205);

        // setelah pemegang lock commit, koneksi kedua bebas membaca barisnya
        expect($reader->selectOne('select status from gonip_lock_probe where id = 1 for update')->status)
            ->toBe('in_progress');
    } finally {
        try {
            $writer->statement('drop table if exists gonip_lock_probe');
        } catch (Throwable) {
            // tabel probe tidak sempat dibuat; tidak ada yang perlu dibersihkan
        }
        DB::disconnect('mysql_secondary');
        config()->offsetUnset('database.connections.mysql_secondary');
    }
});
