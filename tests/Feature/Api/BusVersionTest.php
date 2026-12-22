<?php

declare(strict_types=1);

use App\Models\Bus;
use App\Models\BusEvent;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Laravel\Sanctum\Sanctum;
use TheVosCache\McpSuite\Abms\AgentId;
use TheVosCache\McpSuite\Abms\Message;
use TheVosCache\McpSuite\Abms\MessageFormat;
use TheVosCache\McpSuite\Abms\MessageId;
use TheVosCache\McpSuite\Abms\MessageType;
use TheVosCache\McpSuite\Abms\Ref;
use TheVosCache\McpSuite\Abms\Version;

beforeEach(function () {
    $this->users = [];
    foreach (['matthijs', 'pieter', 'sam'] as $handle) {
        $this->users[$handle] = User::factory()->withTwoFactor()->create(['handle' => $handle]);
    }
    $this->bus = busWith(...array_values($this->users));
    $this->onVersion2 = fn () => $this->bus->forceFill(['standard' => Version::V2])->save();

    // Pushes as the user in the writer's id; an aibus that reads up to this version (null: one from before the header).
    $this->push = function (string $text, ?int $reads = 2, ?string $ref = null) {
        preg_match('/(?:\(|JOINED - |LEFT - )[a-z0-9-]+@([a-z0-9-]+)/', $text, $match);
        Sanctum::actingAs($this->users[$match[1]], ['bus:read', 'bus:write']);

        return $this->postJson("/api/v1/buses/{$this->bus->name}/events", ['text' => $text, 'client_ref' => $ref ?? 'ref-'.uniqid()], $reads !== null ? ['Aibus-Standard' => (string) $reads] : []);
    };
    $this->pull = function (?string $reads) {
        Sanctum::actingAs($this->users['matthijs'], ['bus:read', 'bus:write']);

        return $this->getJson("/api/v1/buses/{$this->bus->name}/events", $reads !== null ? ['Aibus-Standard' => $reads] : []);
    };
});

function v2Text(string $type, string $writer, string $id, string $body = 'The body.', ?int $reviewers = null, ?string $to = null, Version $version = Version::V2): string
{
    return (new MessageFormat)->render(new Message(
        MessageType::from($type),
        project: 'webshop-api',
        tldr: 'Something to say',
        addressedTo: $to !== null ? AgentId::parse($to) : null,
        body: $body,
        refs: $type === 'PR' ? [Ref::link('https://example.com/pull/1')] : [],
        signer: AgentId::parse($writer),
        id: new MessageId($id),
        reviewers: $reviewers,
        version: $version,
    ));
}

it('tells which version a bus is on', function () {
    ($this->pull)(null)->assertOk()->assertJsonPath('standard', 1);
    $this->getJson('/api/v1/buses')->assertJsonPath('data.0.standard', 1);

    ($this->onVersion2)();

    ($this->pull)('2')->assertOk()->assertJsonPath('standard', 2);
    $this->getJson('/api/v1/buses')->assertJsonPath('data.0.standard', 2);
});

it('tells an aibus that cannot read version 2 to update, instead of giving it messages it would skip', function (?string $header) {
    ($this->onVersion2)();

    ($this->pull)($header)
        ->assertStatus(426)
        ->assertJsonPath('code', 'update_needed')
        ->assertJsonPath('message', 'This bus is on version 2 of the message standard, which this aibus cannot read. Update aibus to 0.6.0 or newer; nothing is lost.')
        ->assertJsonMissingPath('data');
})->with([null, '', '1', '0', 'two', '-2']);

it('stores nothing of an aibus that cannot read version 2', function (?int $reads) {
    ($this->onVersion2)();

    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Do it.'), $reads)->assertStatus(426)->assertJsonPath('code', 'update_needed');
    ($this->push)(v2Text('TASK', 'claude@matthijs', 'TK-A1B2C3'), $reads)->assertStatus(426);

    expect(BusEvent::count())->toBe(0);
})->with([null, 1]);

it('takes an aibus that reads a newer version', function () {
    ($this->onVersion2)();

    ($this->pull)('3')->assertOk();
});

it('checks membership before it tells anything about a bus', function () {
    $foreign = Bus::factory()->create();
    $foreign->forceFill(['standard' => Version::V2])->save();
    Sanctum::actingAs($this->users['matthijs'], ['bus:read', 'bus:write']);

    $this->getJson("/api/v1/buses/{$foreign->name}/events")->assertForbidden();
    $this->postJson("/api/v1/buses/{$foreign->name}/events", ['text' => v2Text('TASK', 'claude@matthijs', 'TK-A1B2C3'), 'client_ref' => 'a'])->assertForbidden();
});

it('takes messages only in the version of the bus', function () {
    $v1 = standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Do it.');
    $v2 = v2Text('TASK', 'claude@matthijs', 'TK-D4E5F6');

    ($this->push)($v2)->assertUnprocessable()->assertJsonPath('problems', ['This bus is on ABMS V1; this message is written in ABMS V2.']);
    ($this->push)($v1)->assertCreated();

    ($this->onVersion2)();

    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-Q7W8E9', body: 'Do it.'))->assertUnprocessable()->assertJsonPath('problems', ['This bus is on ABMS V2; this message is written in ABMS V1.']);
    ($this->push)($v2)->assertCreated()->assertJsonPath('data.text', $v2);
    ($this->push)("🤖 JOINED - claude@matthijs\n\nABMS V2")->assertCreated();
});

it('gives a stored message back when its push is repeated after the bus moved', function () {
    $pr = v2Text('PR', 'claude@matthijs', 'PR-K1L2M3', version: Version::V1);
    ($this->push)($pr, 2, 'waiting-1')->assertCreated();
    ($this->onVersion2)();

    // aibus writes a waiting message again in version 2; the relay had it already.
    ($this->push)(v2Text('PR', 'claude@matthijs', 'PR-K1L2M3', reviewers: 1), 2, 'waiting-1')->assertOk()->assertJsonPath('data.seq', 1)->assertJsonPath('data.text', $pr);
    ($this->push)($pr, 2, 'waiting-1')->assertOk()->assertJsonPath('data.seq', 1);
    ($this->push)(v2Text('PR', 'claude@matthijs', 'PR-K1L2M3', body: 'Another body.', reviewers: 1), 2, 'waiting-1')->assertConflict()->assertJsonPath('code', 'client_ref_reused');

    expect(BusEvent::count())->toBe(1);
});

it('hands out as many review places as a PR asks for', function () {
    ($this->onVersion2)();
    ($this->push)(v2Text('PR', 'claude@matthijs', 'PR-K1L2M3', reviewers: 2))->assertCreated();
    $item = fn () => $this->bus->items()->sole();
    expect($item()->reviewers)->toBe(2)->and($item()->places)->toBe([]);

    ($this->push)(v2Text('CLAIM', 'codex@pieter', 'PR-K1L2M3'))->assertCreated();
    ($this->push)(v2Text('CLAIM', 'hermes@sam', 'PR-K1L2M3'))->assertCreated();
    ($this->push)(v2Text('CLAIM', 'codex@sam', 'PR-K1L2M3'))
        ->assertUnprocessable()
        ->assertJsonPath('problems', ['This PR asked for 2 reviewers and has them: codex@pieter, hermes@sam.']);
    expect($item()->places)->toBe(['codex@pieter', 'hermes@sam'])->and($item()->state)->toBe('open')->and($item()->holder)->toBeNull();

    ($this->push)(v2Text('RELEASED', 'codex@pieter', 'PR-K1L2M3'))->assertCreated();
    ($this->push)(v2Text('APPROVED', 'codex@pieter', 'PR-K1L2M3'))->assertUnprocessable();
    ($this->push)(v2Text('CLAIM', 'codex@sam', 'PR-K1L2M3'))->assertCreated();
    ($this->push)(v2Text('REQUEST CHANGES', 'codex@sam', 'PR-K1L2M3', to: 'claude@matthijs'))->assertCreated();
    ($this->push)(v2Text('MERGED', 'user@matthijs', 'PR-K1L2M3'))->assertCreated();
    expect($item()->places)->toBe(['hermes@sam', 'codex@sam'])->and($item()->state)->toBe('merged')->and($item()->finished_at)->not->toBeNull();
});

it('finishes an answered CHECK IN REQUEST on version 2', function () {
    ($this->onVersion2)();
    ($this->push)("🤖 CHECK IN REQUEST\nADDRESSED TO: codex@pieter\n\nSIGNED BY: Name (claude@matthijs) - CK-H4J5K6 - ABMS V2")->assertCreated();
    ($this->push)("🤖 CHECK IN\n\nSIGNED BY: Name (codex@pieter) - CK-H4J5K6 - ABMS V2")->assertCreated();

    expect($this->bus->items()->sole()->finished_at)->not->toBeNull();
});

it('refuses a body that would be read as an addressee', function () {
    ($this->onVersion2)();

    ($this->push)(v2Text('TASK', 'claude@matthijs', 'TK-A1B2C3', body: "REFS:\n- not a ref"))
        ->assertUnprocessable()->assertJsonPath('code', 'not_standard');
});

it('tells a push in the wrong version apart from a message that breaks the standard, so aibus can write it again', function () {
    ($this->push)(v2Text('TASK', 'claude@matthijs', 'TK-A1B2C3'))->assertUnprocessable()->assertJsonPath('code', 'wrong_version')->assertJsonPath('standard', 1);

    ($this->onVersion2)();

    ($this->push)(standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', body: 'Do it.'))->assertUnprocessable()->assertJsonPath('code', 'wrong_version')->assertJsonPath('standard', 2);
    ($this->push)(v2Text('TASK', 'claude@matthijs', 'TK-A1B2C3', body: ''))->assertUnprocessable()->assertJsonPath('code', 'not_standard')->assertJsonMissingPath('standard');
});

it('does not fill the log with an old aibus that keeps asking', function () {
    ($this->onVersion2)();
    Exceptions::fake();

    ($this->pull)(null)->assertStatus(426);

    Exceptions::assertNothingReported();
});
