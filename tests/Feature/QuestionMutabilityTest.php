<?php

use App\Models\Grade;
use App\Models\Question;
use App\Models\User;

// Review utuh 2026-12-03 (Important I3): GradingService membaca ulang bank soal pada
// saat sesi ditutup. Admin yang mengubah kunci, menyetop publish, atau menghapus soal
// sementara masih ada sesi berjalan mengubah hasil yang tidak pernah dilihat peserta.

function bankAdmin(): User
{
    $admin = User::factory()->create(['role' => 'admin']);
    $admin->markEmailAsVerified();

    return $admin;
}

/** @param array<string,mixed> $over */
function questionPayload(Question $q, array $over = []): array
{
    return array_merge([
        'exam_id' => $q->exam_id,
        'materi' => 'M',
        'tingkat' => 'sedang',
        'type' => 'pc',
        'stem' => 'Naskah baru',
        'options' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
        'key' => 'C',
    ], $over);
}

it('menolak perubahan soal saat masih ada sesi ujian berjalan di paketnya', function () {
    [$grade, $peserta] = activeGrade();
    $q = Question::where('exam_id', $grade->exam_id)->first();

    $this->actingAs(bankAdmin());
    session(['totp_ok' => ['at' => now()]]);

    $this->put("/admin/questions/{$q->id}", questionPayload($q))->assertStatus(409);

    expect($q->fresh()->key)->toBe($q->key)
        ->and($q->fresh()->stem)->toBe($q->stem);
});

it('menolak lepas-pasang publish soal saat sesi ujian masih berjalan', function () {
    [$grade, $peserta] = activeGrade();
    $q = Question::where('exam_id', $grade->exam_id)->first();

    $this->actingAs(bankAdmin());
    session(['totp_ok' => ['at' => now()]]);

    $this->put("/admin/questions/{$q->id}/status", ['status' => 'draft'])->assertStatus(409);

    expect($q->fresh()->status)->toBe('published');
});

it('menolak hapus soal saat sesi ujian masih berjalan', function () {
    [$grade, $peserta] = activeGrade();
    $q = Question::where('exam_id', $grade->exam_id)->first();

    $this->actingAs(bankAdmin());
    session(['totp_ok' => ['at' => now()]]);

    $this->delete("/admin/questions/{$q->id}")->assertStatus(409);

    expect(Question::withTrashed()->find($q->id)->trashed())->toBeFalse();
});

it('tetap membolehkan perubahan soal begitu tidak ada sesi berjalan', function () {
    // Guard hanya untuk paket yang sedang dipakai; setelah sesi final/expired, panel
    // harus kembali normal — kalau tidak, admin terkunci selamanya oleh sesi tersisa.
    [$grade, $peserta] = activeGrade();
    $q = Question::where('exam_id', $grade->exam_id)->first();
    Grade::whereKey($grade->id)->update(['status' => 'final', 'submitted_at' => now()]);

    $this->actingAs(bankAdmin());
    session(['totp_ok' => ['at' => now()]]);

    $this->put("/admin/questions/{$q->id}", questionPayload($q))->assertRedirect();

    expect($q->fresh()->stem)->toBe('Naskah baru')->and($q->fresh()->key)->toBe('C');
});
