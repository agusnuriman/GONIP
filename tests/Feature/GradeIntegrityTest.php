<?php

use App\Models\Grade;
use App\Models\GradeAnswer;
use App\Models\GradeEvent;
use App\Models\Question;
use App\Services\ExamAccess;
use App\Services\GradingService;
use Symfony\Component\HttpKernel\Exception\HttpException;

// Review utuh 2026-12-03 menemukan empat celah penutupan sesi. Semua diuji lewat
// model "baris sudah ditutup pihak lain" — bukan lewat urutan request sungguhan,
// karena yang dikunci di sini adalah bentuk tulisannya, bukan timing HTTP.

it('tidak mengubah grade yang sudah final menjadi expired oleh helper', function () {
    // Race expiry vs grading: model di tangan helper masih in_progress, padahal
    // barisnya sudah di-final-kan submit. Timpa = hasil peserta hilang dari peringkat.
    [$g, $user] = activeGrade(deadline: now()->subMinutes(10));
    $stale = Grade::find($g->id);
    Grade::whereKey($g->id)->update(['status' => 'final', 'submitted_at' => now()]);

    ExamAccess::expireIfPastDeadline($stale);

    expect($stale->fresh()->status)->toBe('final')
        ->and(GradeEvent::where('grade_id', $g->id)->where('event', 'expired')->exists())->toBeFalse();
});

it('menandai expired sekali dan mengembalikan baris terkini ke pemanggil', function () {
    [$g, $user] = activeGrade(deadline: now()->subMinutes(10));
    $this->actingAs($user);

    // kontak pertama sesudah grace: sesi ditutup dan pemanggil harus tahu.
    $this->get("/user/exams/{$g->exam_id}/grades/{$g->id}/sections/2")->assertStatus(403);
    expect($g->fresh()->status)->toBe('expired');

    // tolerance tidak boleh lagi berkurang pada sesi yang sudah ditutup (M4).
    $this->postJson("/user/exams/{$g->exam_id}/grades/{$g->id}/decrement-tolerance")
        ->assertStatus(422);
    expect($g->fresh()->tolerance_left)->toBe(5);
});

it('tidak melayani soal seksi yang belum pernah dibuka peserta', function () {
    // Otoritas penilaian = seksi yang sudah dilayani (sections_done), bukan
    // seluruh bank soal paket. Tanpa ini, ID soal dari seksi yang belum dibuka
    // (mis. dari percobaan lain pada paket yang sama) tetap menghasilkan poin.
    [$user, $group, $grade] = gradingFixture([
        'TWK' => array_fill(0, 3, ['key' => 'A']),
        'TIU' => array_fill(0, 2, ['key' => 'B']),
    ]);
    $grade->forceFill(['current_section' => 1, 'sections_done' => [1]])->save();

    $ids = Question::whereIn('exam_id', $group->exams()->pluck('id'))->orderBy('id')->pluck('id');
    $answers = $ids->mapWithKeys(fn ($id) => [$id => 'A'])->all();
    // semua dijawab 'A': kunci TWK = A (benar), kunci TIU = B (salah) → tanpa
    // gerbang seksi, TIU tetap menulis baris; dengan gerbang, seksi 2 tidak ada sama sekali.
    GradingService::finish($grade, $answers);

    expect($grade->fresh()->twk_raw)->toBe(15)
        ->and($grade->fresh()->tiu_raw)->toBe(0)
        ->and(GradeAnswer::where('grade_id', $grade->id)->count())->toBe(3);
});

it('menolak finalisasi ketika sesi terkunci setelah precheck controller', function () {
    // Precheck 423 ada di controller. Yang diuji di sini: GradingService tidak
    // boleh memfinalkan grade yang barisnya sudah ber-locked_at.
    [$user, $group, $grade] = gradingFixture(['TWK' => array_fill(0, 3, ['key' => 'A'])]);
    Grade::whereKey($grade->id)->update(['locked_at' => now()]);

    $ids = Question::whereIn('exam_id', $group->exams()->pluck('id'))->pluck('id');
    $answers = $ids->mapWithKeys(fn ($id) => [$id => 'A'])->all();

    try {
        GradingService::finish($grade, $answers);
        $this->fail('seharusnya ditolak karena sesi terkunci');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(423);
    }

    expect($grade->fresh()->status)->toBe('in_progress');
});

it('menolak finalisasi dari model basi dan tidak menimpa hasil submit pertama', function () {
    // Dua tab menutup sesi yang sama. Yang kedua memegang objek Grade yang masih
    // in_progress, padahal barisnya sudah di-final-kan request pertama. Tanpa
    // re-check di dalam transaksi, nilai peserta pertama tertimpa jawaban tab
    // kedua dan event 'submitted' tercatat dua kali.
    [$user, $group, $grade] = gradingFixture(['TWK' => array_fill(0, 3, ['key' => 'A'])]);
    $ids = Question::whereIn('exam_id', $group->exams()->pluck('id'))->orderBy('id')->pluck('id');

    $tabSatu = Grade::find($grade->id);
    $tabDua = Grade::find($grade->id);

    GradingService::finish($tabSatu, $ids->mapWithKeys(fn ($id) => [$id => 'A'])->all());
    $submittedAt = $grade->fresh()->submitted_at->toIso8601String();

    try {
        // 'B' semua: kalau tembus, twk_raw berubah dari 15 menjadi 0
        GradingService::finish($tabDua, $ids->mapWithKeys(fn ($id) => [$id => 'B'])->all());
        $this->fail('seharusnya ditolak karena sesi sudah final');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(409);
    }

    expect($grade->fresh()->twk_raw)->toBe(15)
        ->and($grade->fresh()->submitted_at->toIso8601String())->toBe($submittedAt)
        ->and(GradeEvent::where('grade_id', $grade->id)->where('event', 'submitted')->count())->toBe(1);
});
