<?php

declare(strict_types=1);

use App\Models\BusEvent;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->matthijs = apiUser('matthijs');
    $this->pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $this->bus = busWith($this->matthijs, $this->pieter);
    $this->push = function (User $user, string $text) {
        Sanctum::actingAs($user, ['bus:read', 'bus:write']);

        return $this->postJson("/api/v1/buses/{$this->bus->name}/events", ['text' => $text, 'client_ref' => 'ref-'.uniqid()]);
    };
    $this->checkIn = "🤖 CHECK IN\n\nSIGNED BY: Pieter's Codex (codex@pieter) - CK-H4J5K6";
    ($this->push)($this->matthijs, "🤖 CHECK IN REQUEST\nADDRESSED TO: codex@pieter\n\nSIGNED BY: Matthijs's Claude (claude@matthijs) - CK-H4J5K6")->assertCreated();
});

it('takes the CHECK IN of the addressed AI, and keeps the request with the open threads', function () {
    ($this->push)($this->pieter, $this->checkIn)->assertCreated();

    $item = $this->bus->items()->sole();
    expect($item->state)->toBe('answered')->and($item->finished_at)->toBeNull();
});

it('refuses a second CHECK IN on an answered request', function () {
    ($this->push)($this->pieter, $this->checkIn)->assertCreated();
    ($this->push)($this->pieter, $this->checkIn)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'not_standard')
        ->assertJsonPath('problems', ['This CHECK IN REQUEST is already answered.']);

    expect(BusEvent::count())->toBe(2);
});

it('goes on with a request that an earlier relay let be answered twice', function () {
    ($this->push)($this->pieter, $this->checkIn)->assertCreated();
    $second = $this->bus->events()->latest('seq')->first()->replicate()->fill(['seq' => 3, 'client_ref' => 'an-earlier-relay']);
    $second->save();
    $this->bus->refresh()->forceFill(['last_seq' => 3])->save();

    ($this->push)($this->pieter, $this->checkIn)
        ->assertUnprocessable()
        ->assertJsonPath('problems', ['This CHECK IN REQUEST is already answered.']);
    ($this->push)($this->matthijs, "🤖 CHECK IN REQUEST\nADDRESSED TO: codex@pieter\n\nSIGNED BY: Matthijs's Claude (claude@matthijs) - CK-H4J5K6")
        ->assertConflict()
        ->assertJsonPath('code', 'id_taken');

    expect(BusEvent::count())->toBe(3);
});
