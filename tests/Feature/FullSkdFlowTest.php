<?php

use App\Models\Exam;
use App\Models\Grade;
use App\Models\Question;
use App\Models\User;

it('walks a complete SKD session like the real exam', function () {
    // register → belum terverifikasi → start ditolak middleware verified
    $this->post('/register', [
        'name' => 'Pendatang Baru',
        'email' => 'baru@gonip.test',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertRedirect('/user/dashboard');
    $baru = User::where('email', 'baru@gonip.test')->firstOrFail();
    expect($baru->hasVerifiedEmail())->toBeFalse();
    $this->actingAs($baru)->get('/user/dashboard')->assertRedirect('/email/verify');

    [$user, $group] = demoOwner();
    $this->actingAs($user);

    // start → redirect ke seksi 1
    $start = $this->post("/user/exam-groups/{$group->id}/start")->assertRedirect();
    $grade = Grade::where('user_id', $user->id)->latest('id')->firstOrFail();

    // kerjakan 3 seksi berurutan; props tidak membocorkan key
    $examIds = Exam::where('exam_group_id', $group->id)->orderBy('section_no')->pluck('id')->all();
    foreach ($examIds as $i => $examId) {
        $n = $i + 1;
        $res = $this->get("/user/exams/{$examId}/grades/{$grade->id}/sections/{$n}")->assertOk();
        $props = inertiaProps($res);
        expect($props['questions'])->toHaveCount(10)
            ->and($props['questions'][0])->not->toHaveKey('key');
    }

    // pindah tab → heartbeat tolerance turun satu
    $dec = $this->postJson("/user/exams/{$examIds[0]}/grades/{$grade->id}/decrement-tolerance")->assertOk();
    expect($dec->json('tolerance_left'))->toBe(4);

    // submit massal: semua jawaban benar sesuai kunci di DB
    $answers = Question::whereIn('exam_id', $examIds)->pluck('key', 'id')->all();
    $this->postJson("/user/exams/{$examIds[0]}/grades/{$grade->id}/exam-end", [
        'answers' => $answers,
    ])->assertRedirect("/user/grades/{$grade->id}");

    // hasil: verdict pass terhadap ambang demo
    $this->get("/user/grades/{$grade->id}")->assertOk()->assertInertia(
        fn (\Inertia\Testing\AssertableInertia $p) => $p->component('Grade/Show')->where('verdict', 'pass')
    );

    // review per soal dengan kunci + pembahasan; paginasi 20/halaman
    $review = inertiaProps($this->get("/user/grades/{$grade->id}/questions"));
    $page2 = inertiaProps($this->get("/user/grades/{$grade->id}/questions?page=2"));
    expect($review['questions']['data'])->toHaveCount(20)
        ->and($page2['questions']['data'])->toHaveCount(10)
        ->and($review['questions']['data'][0])->toHaveKey('explanation');

    // pdf A4
    $pdf = $this->get("/user/grades/{$grade->id}/download-pdf")->assertOk();
    expect($pdf->getContent())->toStartWith('%PDF');

    // ranking: baris sendiri ditandai
    $rows = inertiaProps($this->get("/user/exam-groups/{$group->id}/ranking"))['rows'];
    expect(collect($rows)->firstWhere('mine', true)['grade_id'])->toBe($grade->id);
});

it('locks at zero tolerance, admin release resumes the session', function () {
    [$user, $group] = demoOwner();
    $this->actingAs($user);
    $this->post("/user/exam-groups/{$group->id}/start")->assertRedirect();

    $grade = Grade::where('user_id', $user->id)->latest('id')->firstOrFail();
    $exam1 = Exam::where('exam_group_id', $group->id)->orderBy('section_no')->first();
    $this->get("/user/exams/{$exam1->id}/grades/{$grade->id}/sections/1")->assertOk();

    // sisa tolerance 1 → decrement terakhir mengunci
    $grade->forceFill(['tolerance_left' => 1])->save();
    $this->postJson("/user/exams/{$exam1->id}/grades/{$grade->id}/decrement-tolerance")->assertOk();
    $this->get("/user/exams/{$exam1->id}/grades/{$grade->id}/sections/2")->assertStatus(423);

    $admin = User::factory()->create(['role' => 'admin']);
    $admin->markEmailAsVerified();
    $this->actingAs($admin)->withSession(['totp_ok' => ['at' => now()]])
        ->post("/admin/grades/{$grade->id}/release")->assertRedirect();

    $this->actingAs($user)
        ->get("/user/exams/{$exam1->id}/grades/{$grade->id}/sections/2")
        ->assertOk();
});
