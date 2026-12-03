<?php

use App\Models\User;

it('registers, auto-logs-in and requires email verification before /user', function () {
    $this->post('/register', [
        'name' => 'A', 'email' => 'a@b.c',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertRedirect('/user/dashboard');

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', ['email' => 'a@b.c']);
    $this->get('/user/dashboard')->assertRedirect('/email/verify'); // verified
});

it('throttles login after 6 failures', function () {
    for ($i = 0; $i < 6; $i++) {
        $this->post('/login', ['email' => 'a@b.c', 'password' => 'bad']);
    }
    $this->post('/login', ['email' => 'a@b.c', 'password' => 'bad'])->assertStatus(429);
});

it('lets verified user in, then logs out cleanly', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $this->get('/user/dashboard')->assertRedirect('/email/verify');

    $user->markEmailAsVerified();
    $this->get('/user/dashboard')->assertOk();

    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

it('rejects weak password on register', function () {
    $this->post('/register', [
        'name' => 'A', 'email' => 'x@y.z',
        'password' => 'short', 'password_confirmation' => 'short',
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
});
