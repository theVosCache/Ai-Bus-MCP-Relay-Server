<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

function registration(array $overrides = []): array
{
    return [
        'name' => 'Pieter',
        'email' => 'pieter@example.com',
        'handle' => 'pieter',
        'password' => 'a-long-enough-password',
        'password_confirmation' => 'a-long-enough-password',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
    config()->set('relay.registration', true);
});

it('lets someone make an account with the user role and signs them in', function () {
    User::factory()->admin()->create();

    $this->get('/register')->assertOk()->assertSee('Create an account');
    $this->post('/register', registration())->assertRedirect('/dashboard');

    $user = User::query()->where('handle', 'pieter')->sole();
    expect($user->is_admin)->toBeFalse()
        ->and($user->name)->toBe('Pieter')
        ->and($user->email)->toBe('pieter@example.com')
        ->and($user->email_verified_at)->toBeNull();
    $this->assertAuthenticatedAs($user);
});

it('never makes an admin, also when the form asks for it', function () {
    User::factory()->admin()->create();

    $this->post('/register', registration(['is_admin' => '1', 'isAdmin' => '1', 'role' => 'admin']))->assertRedirect('/dashboard');

    expect(User::query()->where('handle', 'pieter')->sole()->is_admin)->toBeFalse();
});

it('keeps the admin pages closed to a registered account', function () {
    User::factory()->admin()->create();
    $this->post('/register', registration());

    $this->get('/admin/users')->assertForbidden();
});

it('is closed before the first admin exists, so the setup screen stays the way in', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', registration())->assertNotFound();

    expect(User::count())->toBe(0);
});

it('is closed when the configuration turns it off', function () {
    User::factory()->admin()->create();
    config()->set('relay.registration', false);

    $this->get('/register')->assertNotFound();
    $this->post('/register', registration())->assertNotFound();

    expect(User::count())->toBe(1);
});

it('refuses an e-mail address or handle that is taken', function () {
    User::factory()->admin()->create(['email' => 'pieter@example.com', 'handle' => 'pieter']);

    $this->post('/register', registration())->assertSessionHasErrors(['email', 'handle']);

    expect(User::count())->toBe(1);
});

it('refuses a password that does not match its repeat', function () {
    User::factory()->admin()->create();

    $this->post('/register', registration(['password_confirmation' => 'something-else-entirely']))->assertSessionHasErrors('password');

    expect(User::count())->toBe(1);
});

it('links to registration from the login page only while it is open', function () {
    User::factory()->admin()->create();
    $this->get('/login')->assertSee(route('register'));

    config()->set('relay.registration', false);
    $this->get('/login')->assertDontSee('/register')->assertSee('Ask a relay admin to add you.');
});

it('does not show the registration page to someone signed in', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/register')->assertRedirect('/dashboard');
});
