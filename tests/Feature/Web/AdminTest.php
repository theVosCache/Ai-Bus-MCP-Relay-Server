<?php

declare(strict_types=1);

use App\Models\Bus;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('keeps people who are not admins out', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())->get('/admin/users')->assertForbidden();
    $this->get('/admin/buses')->assertForbidden();
});

it('asks an admin for strong authentication first', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertRedirect('/settings/security');
});

it('lets an admin in without strong authentication when the app runs locally', function () {
    app()->detectEnvironment(fn (): string => 'local');

    $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertOk();
});

it('adds a person, who gets a link to set a password', function () {
    Notification::fake();
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($admin->email);
    $this->post('/admin/users', ['name' => 'Pieter', 'email' => 'pieter@example.com', 'handle' => 'pieter'])
        ->assertRedirect('/admin/users')
        ->assertSessionHasNoErrors();

    $pieter = User::where('handle', 'pieter')->sole();
    expect($pieter->is_admin)->toBeFalse();
    Notification::assertSentTo($pieter, ResetPassword::class);
});

it('refuses a bad or taken handle', function (string $handle) {
    $admin = User::factory()->admin()->withTwoFactor()->create(['handle' => 'admin']);

    $this->actingAs($admin)->post('/admin/users', ['name' => 'X', 'email' => 'x@example.com', 'handle' => $handle])
        ->assertSessionHasErrors('handle');
})->with(['Pieter', '9lives', 'admin']);

it('creates a bus and manages its members', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $pieter = User::factory()->create(['handle' => 'pieter']);

    $this->actingAs($admin)->post('/admin/buses', ['name' => 'team'])->assertRedirect('/admin/buses');
    $bus = Bus::where('name', 'team')->sole();

    $this->post("/admin/buses/{$bus->name}/members", ['handle' => 'pieter'])->assertRedirect('/admin/buses');
    expect($bus->hasMember($pieter))->toBeTrue();

    $this->post("/admin/buses/{$bus->name}/members", ['handle' => 'nobody'])->assertSessionHasErrors('handle');

    $this->delete("/admin/buses/{$bus->name}/members/{$pieter->id}")->assertRedirect('/admin/buses');
    expect($bus->fresh()->hasMember($pieter))->toBeFalse();

    $this->get('/admin/buses')->assertOk()->assertSee('team');
});

it('refuses a bad bus name', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    Bus::factory()->create(['name' => 'team']);

    $this->actingAs($admin)->post('/admin/buses', ['name' => 'Team Bus'])->assertSessionHasErrors('name');
    $this->post('/admin/buses', ['name' => 'team'])->assertSessionHasErrors('name');
});
