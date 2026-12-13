<?php

declare(strict_types=1);

use App\Models\User;

it('returns the events of a bus in order, after a seq', function () {
    $user = apiUser('matthijs');
    $bus = busWith($user);
    foreach (['TK-AAAAA1', 'TK-AAAAA2', 'TK-AAAAA3'] as $id) {
        $this->postJson("/api/v1/buses/{$bus->name}/events", ['text' => standardText('TASK', 'claude@matthijs', $id, body: 'Do it.'), 'client_ref' => $id])->assertCreated();
    }

    $this->getJson("/api/v1/buses/{$bus->name}/events?after=1&limit=1")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.seq', 2)
        ->assertJsonPath('data.0.id', 'TK-AAAAA2')
        ->assertJsonPath('next_after', 2);

    $this->getJson("/api/v1/buses/{$bus->name}/events")
        ->assertJsonPath('data.*.seq', [1, 2, 3]);
});

it('refuses a bus the person is not a member of', function () {
    apiUser();
    $bus = busWith(User::factory()->create());

    $this->getJson("/api/v1/buses/{$bus->name}/events")->assertForbidden()->assertJsonPath('code', 'refused');
});

it('says when a bus does not exist', function () {
    apiUser();

    $this->getJson('/api/v1/buses/nothere/events')->assertNotFound()->assertJsonPath('code', 'not_found');
});

it('needs the bus:read ability', function () {
    $user = apiUser(abilities: ['bus:write']);
    $bus = busWith($user);

    $this->getJson("/api/v1/buses/{$bus->name}/events")->assertForbidden()->assertJsonPath('code', 'refused');
});

it('caps a page at 500 events', function () {
    $user = apiUser();
    $bus = busWith($user);

    $this->getJson("/api/v1/buses/{$bus->name}/events?limit=501")->assertUnprocessable()->assertJsonPath('code', 'invalid');
});
