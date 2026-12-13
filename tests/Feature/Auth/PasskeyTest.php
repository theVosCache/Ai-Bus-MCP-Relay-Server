<?php

declare(strict_types=1);

use App\Models\User;

it('offers passkey login options to guests', function () {
    $this->getJson('/passkeys/login/options')
        ->assertOk()
        ->assertJsonStructure(['options' => ['challenge', 'rpId']]);
});

it('needs a recent password confirmation to add a passkey', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/user/passkeys/options')->assertRedirect('/user/confirm-password');

    $this->withSession(['auth.password_confirmed_at' => time()])
        ->getJson('/user/passkeys/options')
        ->assertOk()
        ->assertJsonPath('options.rp.id', parse_url(config('app.url'), PHP_URL_HOST));
});

it('counts a passkey as strong authentication', function () {
    $user = User::factory()->create();
    expect($user->hasStrongAuthentication())->toBeFalse();

    $user->passkeys()->create([
        'name' => 'MacBook',
        'credential_id' => 'credential-1',
        'credential' => ['publicKeyCredentialId' => 'credential-1'],
    ]);

    expect($user->fresh()->hasStrongAuthentication())->toBeTrue();
});

it('shows the passkeys on the security page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/settings/security')
        ->assertOk()
        ->assertSee('Passkeys')
        ->assertSee('Add a passkey');
});
