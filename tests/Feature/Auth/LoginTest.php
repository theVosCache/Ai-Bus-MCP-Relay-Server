<?php

declare(strict_types=1);

use App\Models\User;

it('shows the login page with a passkey sign-in', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Sign in')
        ->assertSee('Sign in with a passkey');
});

it('has no registration when it is turned off', function () {
    config()->set('relay.registration', false);
    User::factory()->admin()->create();

    $this->get('/register')->assertNotFound();
    $this->post('/register', ['email' => 'someone@example.com'])->assertNotFound();
});

it('signs in with e-mail and password and lands on the dashboard', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

it('refuses a wrong password', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('throttles login attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertStatus(429);
    $this->assertGuest();
});

it('sends guests from the dashboard to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('signs out', function () {
    $this->actingAs(User::factory()->create())
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest();
});
