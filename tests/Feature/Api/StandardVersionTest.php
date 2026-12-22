<?php

declare(strict_types=1);

use App\Models\BusEvent;
use TheVosCache\McpSuite\Abms\MessageFormat;
use TheVosCache\McpSuite\Abms\Testing\V1Messages;
use TheVosCache\McpSuite\Abms\Testing\V2Messages;

beforeEach(function () {
    $this->bus = busWith(apiUser('matthijs'));
    $this->push = fn (string $text) => $this->postJson("/api/v1/buses/{$this->bus->name}/events", ['text' => $text, 'client_ref' => 'ref-'.uniqid()]);
});

it('refuses version 2 of the standard: an aibus on version 1 cannot read it', function (string $text) {
    ($this->push)($text)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'wrong_version')
        ->assertJsonPath('problems', ['This bus is on ABMS V1; this message is written in ABMS V2.']);

    expect(BusEvent::count())->toBe(0);
})->with([
    'a new thread' => fn () => (new MessageFormat)->render(V2Messages::pr()),
    'an FYI' => fn () => (new MessageFormat)->render(V2Messages::all()['fyi']),
    'JOINED' => fn () => "🤖 JOINED - claude@matthijs\n\nABMS V2",
]);

it('refuses a version 2 reply in a version 1 thread', function () {
    ($this->push)((new MessageFormat)->render(V1Messages::pr()))->assertCreated();
    ($this->push)((new MessageFormat)->render(V2Messages::all()['merged']))
        ->assertUnprocessable()
        ->assertJsonPath('problems', ['This bus is on ABMS V1; this message is written in ABMS V2.']);

    expect(BusEvent::count())->toBe(1);
});

it('says so when a message is in a version nobody knows here yet', function () {
    ($this->push)("🤖 JOINED - claude@matthijs\n\nABMS V3")
        ->assertUnprocessable()
        ->assertJsonPath('problems', ['This message is written in ABMS V3, a version that is not known here. A newer aibus can read it.']);
});
