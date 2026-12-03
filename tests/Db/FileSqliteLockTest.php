<?php

use Illuminate\Support\Facades\DB;

// Regresi demo: POST exam-end baliknya 500 di server dev (database sqlite
// berbentuk file) ketika request heartbeat/poll bertumpuk dengan request submit.
// Suite memakai :memory: sehingga kelas kegagalan ini tidak pernah terlihat.
it('tetap menyelesaikan tulisannya walau koneksi lain menahan lock file database', function () {
    $file = database_path('gonip-lock-probe.sqlite');
    foreach ([$file, $file . '-wal', $file . '-shm'] as $path) {
        @unlink($path);
    }
    file_put_contents($file, '');

    $original = config('database.connections.sqlite');
    config()->set('database.connections.sqlite.database', $file);
    config()->set('database.connections.sqlite_reader', array_merge(
        $original,
        ['database' => $file],
    ));

    try {
        $writer = DB::connection('sqlite');
        $writer->statement('create table probe_rows (id integer primary key, payload text)');
        $writer->statement("insert into probe_rows (payload) values ('seed')");

        // koneksi kedua meniru request lain yang masih membaca saat submit berjalan
        $reader = DB::connection('sqlite_reader');
        $reader->beginTransaction();
        $reader->selectOne('select count(*) as c from probe_rows');

        $writer->beginTransaction();
        for ($i = 0; $i < 40; $i++) {
            $writer->statement('insert into probe_rows (payload) values (?)', [str_repeat('x', 900) . $i]);
        }
        $writer->commit();

        $reader->rollBack();

        expect((int) $writer->selectOne('select count(*) as c from probe_rows')->c)->toBe(41);
    } finally {
        DB::disconnect('sqlite_reader');
        config()->set('database.connections.sqlite', $original);
        DB::purge('sqlite');
        foreach ([$file, $file . '-wal', $file . '-shm'] as $path) {
            @unlink($path);
        }
    }
});
