<?php

declare(strict_types=1);

use App\Models\User;

it('tells the person who they are and which buses they are on', function () {
    $user = apiUser('matthijs');
    $bus = busWith($user);
    busWith(User::factory()->create());

    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertExactJson(['data' => ['name' => $user->name, 'handle' => 'matthijs', 'buses' => [$bus->name]]]);
});

it('needs a token', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
});

it('refuses an expired token', function () {
    $user = User::factory()->withTwoFactor()->create();
    $token = $user->createToken('laptop', ['bus:read'], now()->subMinute())->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('refuses a revoked token', function () {
    $user = User::factory()->withTwoFactor()->create();
    $token = $user->createToken('laptop', ['bus:read'], now()->addDay());
    $token->accessToken->delete();

    $this->withToken($token->plainTextToken)->getJson('/api/v1/me')->assertUnauthorized();
});

it('lists only the buses the person is a member of', function () {
    $user = apiUser();
    $mine = busWith($user);
    busWith(User::factory()->create());

    $this->getJson('/api/v1/buses')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', $mine->name);
});

it('throttles the API per token', function () {
    apiUser();

    foreach (range(1, 120) as $request) {
        $this->getJson('/api/v1/me')->assertOk();
    }

    $this->getJson('/api/v1/me')->assertTooManyRequests()->assertJsonPath('code', 'rate_limited');
});
