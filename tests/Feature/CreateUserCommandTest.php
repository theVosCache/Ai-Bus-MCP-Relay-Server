<?php

declare(strict_types=1);

use App\Models\User;

it('creates the first admin with a handle', function () {
    $this->artisan('relay:user', ['email' => 'matthijs@example.com', 'name' => 'Matthijs', 'handle' => 'matthijs', '--admin' => true])
        ->expectsOutputToContain('Created matthijs@example.com')
        ->assertSuccessful();

    $user = User::where('email', 'matthijs@example.com')->firstOrFail();
    expect($user->handle)->toBe('matthijs')
        ->and($user->is_admin)->toBeTrue();
});

it('refuses a handle that cannot be the user part of an agent id', function (string $handle) {
    $this->artisan('relay:user', ['email' => 'x@example.com', 'name' => 'X', 'handle' => $handle])
        ->assertFailed();

    expect(User::count())->toBe(0);
})->with(['Matthijs', '1matthijs', 'mat thijs', 'mat@thijs', '']);

it('refuses a handle that is taken', function () {
    User::factory()->create(['handle' => 'matthijs']);

    $this->artisan('relay:user', ['email' => 'other@example.com', 'name' => 'Other', 'handle' => 'matthijs'])
        ->assertFailed();
});
