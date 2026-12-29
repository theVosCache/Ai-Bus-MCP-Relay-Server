<?php

declare(strict_types=1);

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

function confirmedTwoFactorUser(): array
{
    $google2fa = new Google2FA;
    $secret = $google2fa->generateSecretKey();
    $user = User::factory()->create([
        'two_factor_secret' => encrypt($secret),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-one', 'recovery-code-two'])),
        'two_factor_confirmed_at' => now(),
    ]);

    return [$user, $secret, $google2fa];
}

it('asks for the code after the password when two-factor is confirmed', function () {
    [$user, $secret, $google2fa] = confirmedTwoFactorUser();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/two-factor-challenge');
    $this->assertGuest();

    $this->get('/two-factor-challenge')->assertOk()->assertSee('authentication code');

    $this->post('/two-factor-challenge', ['code' => $google2fa->getCurrentOtp($secret)])
        ->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});

it('accepts a recovery code once', function () {
    [$user] = confirmedTwoFactorUser();

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post('/two-factor-challenge', ['recovery_code' => 'recovery-code-one'])->assertRedirect('/dashboard');

    expect($user->fresh()->recoveryCodes())->not->toContain('recovery-code-one');
});

it('refuses a wrong code', function () {
    [$user] = confirmedTwoFactorUser();

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect('/two-factor-challenge');

    $this->assertGuest();
});

it('needs a recent password confirmation to turn two-factor on', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/user/two-factor-authentication')->assertRedirect('/user/confirm-password');
});

it('turns two-factor on only after a first valid code', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->post('/user/two-factor-authentication')->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->two_factor_secret)->not->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->hasStrongAuthentication())->toBeFalse();

    $this->get('/settings/security')->assertOk()->assertSee('Scan this QR code');

    $code = (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret));
    $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertSessionHasNoErrors();

    expect($user->fresh()->two_factor_confirmed_at)->not->toBeNull()
        ->and($user->fresh()->hasStrongAuthentication())->toBeTrue();
});

it('shows the setup key below the QR code, only until two-factor is confirmed', function () {
    $secret = 'KRSXG5CTMVRXEZLU';
    $user = User::factory()->create(['two_factor_secret' => encrypt($secret)]);

    $this->actingAs($user)->get('/settings/security')->assertOk()->assertSeeInOrder(['Scan this QR code', '<svg', $secret], false);

    $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    $this->get('/settings/security')->assertOk()->assertDontSee($secret);
});
