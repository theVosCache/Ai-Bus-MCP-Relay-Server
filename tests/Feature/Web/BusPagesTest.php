<?php

declare(strict_types=1);

use App\Models\User;

it('shows my buses with their latest event on the dashboard', function () {
    $user = apiUser('matthijs');
    $bus = busWith($user);
    $this->postJson("/api/v1/buses/{$bus->name}/events", ['text' => '🤖 JOINED - claude@matthijs', 'client_ref' => 'a'])->assertCreated();

    $this->actingAs($user, 'web')->get('/dashboard')
        ->assertOk()
        ->assertSee($bus->name)
        ->assertSee('🤖 JOINED - claude@matthijs');
});

it('shows the events of a bus, newest first', function () {
    $user = apiUser('matthijs');
    $bus = busWith($user);
    $this->postJson("/api/v1/buses/{$bus->name}/events", ['text' => '🤖 JOINED - claude@matthijs', 'client_ref' => 'a']);
    $this->postJson("/api/v1/buses/{$bus->name}/events", ['text' => standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Add GET /health.'), 'client_ref' => 'b']);

    $this->actingAs($user, 'web')->get("/buses/{$bus->name}")
        ->assertOk()
        ->assertSeeInOrder(['Add GET /health.', '🤖 JOINED - claude@matthijs']);
});

it('keeps people out of buses they are not a member of', function () {
    $bus = busWith(User::factory()->create());

    $this->actingAs(User::factory()->create())->get("/buses/{$bus->name}")->assertForbidden();
});
