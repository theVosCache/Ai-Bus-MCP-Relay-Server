<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Sanctum\PersonalAccessToken;

function confirmedSession(): array
{
    return ['auth.password_confirmed_at' => time()];
}

it('asks for two-factor or a passkey before tokens can be made', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/settings/tokens')
        ->assertRedirect('/settings/security')
        ->assertSessionHas('status', 'Set up two-factor authentication or a passkey first.');

    $this->withSession(confirmedSession())->post('/settings/tokens', ['name' => 'MacBook'])->assertRedirect('/settings/security');
    expect(PersonalAccessToken::count())->toBe(0);
});

it('lets a person make tokens without two-factor or a passkey when the app runs locally', function () {
    app()->detectEnvironment(fn (): string => 'local');
    $this->withoutMiddleware(PreventRequestForgery::class);
    $user = User::factory()->create();

    $this->actingAs($user)->get('/settings/tokens')->assertOk();
    $this->withSession(confirmedSession())->post('/settings/tokens', ['name' => 'MacBook'])->assertRedirect('/settings/tokens');

    expect($user->tokens()->count())->toBe(1);
});

it('needs a recent password confirmation to make a token', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->get('/settings/tokens')->assertOk()->assertSee('No tokens yet.');
    $this->post('/settings/tokens', ['name' => 'MacBook'])->assertRedirect('/user/confirm-password');
});

it('makes a token for reading and writing buses, shown once, that expires', function () {
    $user = User::factory()->withTwoFactor()->create();

    $response = $this->actingAs($user)->withSession(confirmedSession())
        ->post('/settings/tokens', ['name' => 'MacBook'])
        ->assertRedirect('/settings/tokens');

    $plain = $response->getSession()->get('token');
    $token = $user->tokens()->sole();
    expect($plain)->toStartWith($token->id.'|')
        ->and($token->abilities)->toBe(['bus:read', 'bus:write'])
        ->and($token->expires_at->isBetween(now()->addDays(89), now()->addDays(91)))->toBeTrue();

    $this->get('/settings/tokens')->assertSee($plain)->assertSee('MacBook');
    $this->get('/settings/tokens')->assertDontSee($plain);
});

it('shows a connect line with the relay address and the new token, once', function () {
    config(['app.url' => 'https://relay.example.com']);
    $user = User::factory()->withTwoFactor()->create();

    $response = $this->actingAs($user)->withSession(confirmedSession())->post('/settings/tokens', ['name' => 'MacBook']);
    $plain = $response->getSession()->get('token');

    $lines = connectLinesOn($this->get('/settings/tokens')->assertSee('Connect line.')->getContent());
    expect($lines)->toHaveCount(1)
        ->and(decodeConnectLine($lines[0]))->toBe(['url' => 'https://relay.example.com', 'token' => $plain]);

    expect(connectLinesOn($this->get('/settings/tokens')->getContent()))->toBe([]);
});

it('revokes a token, but only one of your own', function () {
    $user = User::factory()->withTwoFactor()->create();
    $mine = $user->createToken('mine', ['bus:read'])->accessToken;
    $other = User::factory()->withTwoFactor()->create()->createToken('theirs', ['bus:read'])->accessToken;

    $this->actingAs($user)->delete("/settings/tokens/{$other->id}")->assertNotFound();
    $this->delete("/settings/tokens/{$mine->id}")->assertRedirect('/settings/tokens');

    expect(PersonalAccessToken::pluck('name')->all())->toBe(['theirs']);
});

it('revokes every token when two-factor goes off and no passkey is left', function () {
    $user = User::factory()->withTwoFactor()->create();
    $user->createToken('laptop', ['bus:read']);

    $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
    event(new TwoFactorAuthenticationDisabled($user));

    expect($user->tokens()->count())->toBe(0);
});

it('keeps the tokens when two-factor goes off but a passkey is left', function () {
    $user = User::factory()->withTwoFactor()->create();
    $user->passkeys()->create(['name' => 'MacBook', 'credential_id' => 'credential-1', 'credential' => ['publicKeyCredentialId' => 'credential-1']]);
    $user->createToken('laptop', ['bus:read']);

    $user->forceFill(['two_factor_confirmed_at' => null])->save();
    event(new TwoFactorAuthenticationDisabled($user));

    expect($user->tokens()->count())->toBe(1);
});

it('revokes every token when the last passkey is removed and two-factor is off', function () {
    $user = User::factory()->create();
    $passkey = $user->passkeys()->create(['name' => 'MacBook', 'credential_id' => 'credential-1', 'credential' => ['publicKeyCredentialId' => 'credential-1']]);
    $user->createToken('laptop', ['bus:read']);

    $this->actingAs($user)->withSession(confirmedSession())->deleteJson("/user/passkeys/{$passkey->id}")->assertSuccessful();

    expect($user->tokens()->count())->toBe(0);
});

it('keeps the tokens when two-factor goes off while the app runs locally', function () {
    app()->detectEnvironment(fn (): string => 'local');
    $user = User::factory()->create();
    $user->createToken('laptop', ['bus:read']);

    event(new TwoFactorAuthenticationDisabled($user));

    expect($user->tokens()->count())->toBe(1);
});
