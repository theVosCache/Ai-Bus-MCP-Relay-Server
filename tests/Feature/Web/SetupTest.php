<?php

declare(strict_types=1);

use App\Actions\Users\CreateFirstAdmin;
use App\Data\NewUser;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function firstAdmin(array $overrides = []): array
{
    return [
        'name' => 'Matthijs',
        'email' => 'matthijs@example.com',
        'handle' => 'matthijs',
        'password' => 'a-long-enough-password',
        'password_confirmation' => 'a-long-enough-password',
        ...$overrides,
    ];
}

function runLocally(): void
{
    app()->detectEnvironment(fn (): string => 'local');
    test()->withoutMiddleware(PreventRequestForgery::class);
}

it('is off outside local when no setup code is configured', function () {
    config()->set('relay.setup_code', '');

    $this->get('/setup')->assertNotFound();
    $this->post('/setup', firstAdmin())->assertNotFound();

    expect(User::count())->toBe(0);
});

it('is closed once someone has an account', function () {
    config()->set('relay.setup_code', 'the-setup-code');
    User::factory()->create();

    $this->get('/setup')->assertNotFound();
    $this->post('/setup', firstAdmin(['setup_code' => 'the-setup-code']))->assertNotFound();

    expect(User::count())->toBe(1);
});

it('asks for the setup code outside local', function () {
    config()->set('relay.setup_code', 'the-setup-code');

    $this->get('/setup')->assertOk()->assertSee('Setup code');
});

it('refuses a wrong setup code', function () {
    config()->set('relay.setup_code', 'the-setup-code');

    $this->post('/setup', firstAdmin(['setup_code' => 'a-guess']))->assertSessionHasErrors('setup_code');
    $this->post('/setup', firstAdmin())->assertSessionHasErrors('setup_code');

    expect(User::count())->toBe(0);
});

it('creates the first admin with the right setup code and signs them in', function () {
    Notification::fake();
    config()->set('relay.setup_code', 'the-setup-code');

    $this->post('/setup', firstAdmin(['setup_code' => 'the-setup-code']))->assertRedirect('/dashboard');

    $admin = User::sole();
    expect($admin->is_admin)->toBeTrue()
        ->and($admin->handle)->toBe('matthijs')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('a-long-enough-password', $admin->password))->toBeTrue();
    $this->assertAuthenticatedAs($admin);
    Notification::assertNothingSent();
});

it('needs no setup code when the app runs locally', function () {
    runLocally();
    config()->set('relay.setup_code', '');

    $this->get('/setup')->assertOk()->assertDontSee('Setup code');
    $this->post('/setup', firstAdmin())->assertRedirect('/dashboard');

    expect(User::sole()->is_admin)->toBeTrue();
});

it('refuses a bad handle or an unconfirmed password', function (array $overrides, string $field) {
    config()->set('relay.setup_code', 'the-setup-code');

    $this->post('/setup', firstAdmin(['setup_code' => 'the-setup-code', ...$overrides]))->assertSessionHasErrors($field);

    expect(User::count())->toBe(0);
})->with([
    'handle with capitals' => [['handle' => 'Matthijs'], 'handle'],
    'password not confirmed' => [['password_confirmation' => 'something-else'], 'password'],
]);

it('slows down guessing the setup code', function () {
    config()->set('relay.setup_code', 'the-setup-code');

    foreach (range(1, 5) as $attempt) {
        $this->post('/setup', firstAdmin(['setup_code' => "guess-{$attempt}"]));
    }

    $this->post('/setup', firstAdmin(['setup_code' => 'the-setup-code']))->assertTooManyRequests();
});

it('points to the setup screen from the sign-in page while there is no account', function () {
    config()->set('relay.setup_code', 'the-setup-code');

    $this->get('/login')->assertSee('First-run setup is open');

    User::factory()->create();
    $this->get('/login')->assertDontSee('First-run setup is open');
});

it('creates no second admin when an account appeared in the meantime', function () {
    User::factory()->create();

    $admin = app(CreateFirstAdmin::class)->execute(
        new NewUser(name: 'Late', email: 'late@example.com', handle: 'late', isAdmin: true),
        'a-long-enough-password',
    );

    expect($admin)->toBeNull()
        ->and(User::count())->toBe(1);
});
