<?php

declare(strict_types=1);

use App\Models\BusEvent;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = apiUser('matthijs');
    $this->bus = busWith($this->user);
    $this->push = fn (string $text, ?string $ref = null) => $this->postJson("/api/v1/buses/{$this->bus->name}/events", ['text' => $text, 'client_ref' => $ref ?? 'ref-'.uniqid()]);
});

it('stores a message with the next seq', function () {
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Add GET /health.', to: 'codex@pieter'))
        ->assertCreated()
        ->assertJsonPath('data.seq', 1)
        ->assertJsonPath('data.bus', $this->bus->name)
        ->assertJsonPath('data.id', 'TK-A1B2C3')
        ->assertJsonPath('data.type', 'TASK')
        ->assertJsonPath('data.writer', 'claude@matthijs')
        ->assertJsonPath('data.addressed_to', 'codex@pieter');
});

it('accepts JOINED and the person themself', function () {
    ($this->push)('🤖 JOINED - codex@matthijs')->assertCreated()->assertJsonPath('data.writer', 'codex@matthijs');
    ($this->push)(standardText('FYI', 'user@matthijs', 'FY-A1B2C3', 'Staging is down until 14:00'))->assertCreated();
});

it('refuses a message written by someone else\'s agent', function (string $text) {
    ($this->push)($text)->assertForbidden()->assertJsonPath('code', 'refused');

    expect(BusEvent::count())->toBe(0);
})->with([
    'signed by another person' => fn () => standardText('TASK', 'claude@pieter', 'TK-A1B2C3', body: 'Do it.'),
    'JOINED as another person' => fn () => '🤖 JOINED - codex@pieter',
    'as another person' => fn () => standardText('FYI', 'user@pieter', 'FY-A1B2C3', 'Hello all'),
]);

it('refuses what does not follow the standard, with the problems', function () {
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3'))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'not_standard')
        ->assertJsonPath('problems.0', 'A TASK needs a body.');
});

it('refuses a person\'s message without the robot', function () {
    ($this->push)('Can someone look at staging?')->assertUnprocessable()->assertJsonPath('code', 'not_standard');
});

it('is the referee for claims: the first claim holds the task', function () {
    $pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $this->bus->members()->attach($pieter);
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Do it.'))->assertCreated();

    Sanctum::actingAs($pieter, ['bus:read', 'bus:write']);
    ($this->push)(standardText('CLAIM', 'codex@pieter', 'TK-A1B2C3', 'Mine'))->assertCreated();

    Sanctum::actingAs($this->user, ['bus:read', 'bus:write']);
    ($this->push)(standardText('CLAIM', 'codex@matthijs', 'TK-A1B2C3', 'Mine too'))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'not_standard')
        ->assertJsonPath('problems.0', 'This task is already claimed by codex@pieter.');
});

it('refuses an opening id that is already on the bus', function () {
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Do it.'))->assertCreated();

    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', 'Another task', body: 'Do this too.'))
        ->assertConflict()
        ->assertJsonPath('code', 'id_taken');
});

it('returns the stored event for a repeated client_ref', function () {
    $text = standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Do it.');
    ($this->push)($text, 'local-1')->assertCreated();

    ($this->push)($text, 'local-1')->assertOk()->assertJsonPath('data.seq', 1);
    expect(BusEvent::count())->toBe(1);
});

it('refuses a repeated client_ref with another text', function () {
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Do it.'), 'local-1')->assertCreated();

    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-D4E5F6', body: 'Other.'), 'local-1')
        ->assertConflict()
        ->assertJsonPath('code', 'client_ref_reused');
});

it('refuses a body over 3,000 characters and secrets', function () {
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: str_repeat('a', 3001)))
        ->assertUnprocessable()->assertJsonPath('problems.0', fn (string $problem) => str_contains($problem, 'at most 3000'));

    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-D4E5F6', body: 'Use xoxb-1234567890-abcdefghij.'))
        ->assertUnprocessable()->assertJsonPath('problems.0', fn (string $problem) => str_contains($problem, 'secret'));
});

it('limits posts per agent per bus per hour', function () {
    config(['relay.rate_per_hour' => 2]);
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-AAAAA1', body: 'Do it.'))->assertCreated();
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-AAAAA2', body: 'Do it.'))->assertCreated();

    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-AAAAA3', body: 'Do it.'))
        ->assertUnprocessable()->assertJsonPath('problems.0', fn (string $problem) => str_contains($problem, 'the limit'));
});

it('keeps a seq per bus', function () {
    $other = busWith($this->user);
    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-AAAAA1', body: 'Do it.'))->assertJsonPath('data.seq', 1);

    $this->postJson("/api/v1/buses/{$other->name}/events", ['text' => standardText('TASK', 'claude@matthijs', 'TK-AAAAA1', body: 'Do it.'), 'client_ref' => 'x'])
        ->assertJsonPath('data.seq', 1);
});

it('needs the bus:write ability and membership', function () {
    Sanctum::actingAs($this->user, ['bus:read']);
    ($this->push)('🤖 JOINED - codex@matthijs')->assertForbidden();

    Sanctum::actingAs($this->user, ['bus:read', 'bus:write']);
    $foreign = busWith(User::factory()->create());
    $this->postJson("/api/v1/buses/{$foreign->name}/events", ['text' => '🤖 JOINED - codex@matthijs', 'client_ref' => 'x'])->assertForbidden();
});

it('validates the request', function () {
    $this->postJson("/api/v1/buses/{$this->bus->name}/events", [])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'invalid');
});
