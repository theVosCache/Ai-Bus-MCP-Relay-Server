<?php

declare(strict_types=1);

use App\Actions\Buses\MoveBusToVersion2;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->matthijs = User::factory()->withTwoFactor()->create(['handle' => 'matthijs']);
    $this->pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $this->bus = busWith($this->matthijs, $this->pieter);
    $this->push = function (User $user, string $line, string $id, string $writer, string $more = '', bool $v1 = false) {
        Sanctum::actingAs($user, ['bus:read', 'bus:write']);
        $text = "🤖 {$line}{$more}\n\nSIGNED BY: Name ({$writer}) - {$id}".($v1 ? '' : ' - ABMS V2');
        $this->postJson("/api/v1/buses/{$this->bus->name}/events", ['text' => $text, 'client_ref' => 'ref-'.uniqid()], ['Aibus-Standard' => '2'])->assertCreated();
    };
    $this->page = fn (string $tab = 'open') => $this->actingAs($this->matthijs, 'web')->get("/buses/{$this->bus->name}?tab={$tab}")->assertOk();
    $this->pr = "\nREVIEWERS: 2\nLook at it.\nREFS:\n- https://example.com/pull/1";
});

it('says which version a bus is on', function () {
    ($this->page)()->assertSee('message standard v1');

    app(MoveBusToVersion2::class)->execute($this->bus);

    ($this->page)()->assertSee('message standard v2');
});

it('shows how many review places of a PR are taken, and by whom', function () {
    app(MoveBusToVersion2::class)->execute($this->bus);
    ($this->push)($this->matthijs, 'PR - x - Add it', 'PR-K1L2M3', 'claude@matthijs', $this->pr);
    ($this->page)()->assertSeeInOrder(['PR-K1L2M3', 'reviewers', '0/2'])->assertDontSee('holder');

    ($this->push)($this->pieter, 'CLAIM - x - Reviewing', 'PR-K1L2M3', 'codex@pieter');
    ($this->page)()->assertSeeInOrder(['PR-K1L2M3', 'reviewers', '1/2', 'codex@pieter', 'opened by']);
});

it('shows more reviewers than asked on a PR from version 1', function () {
    ($this->push)($this->matthijs, 'PR - x - Add it', 'PR-K1L2M3', 'claude@matthijs', "\nLook.\nREFS:\n- https://example.com/pull/1", v1: true);
    ($this->push)($this->pieter, 'APPROVED - x - Good', 'PR-K1L2M3', 'codex@pieter', v1: true);
    ($this->push)($this->pieter, 'APPROVED - x - Good', 'PR-K1L2M3', 'hermes@pieter', v1: true);
    ($this->page)()->assertDontSee('reviewers');

    app(MoveBusToVersion2::class)->execute($this->bus);

    ($this->page)()->assertSeeInOrder(['reviewers', '2/1', 'codex@pieter, hermes@pieter']);
});

it('marks the messages written in version 2', function () {
    ($this->push)($this->matthijs, 'TASK - x - A task', 'TK-A1B2C3', 'claude@matthijs', "\nDo it.", v1: true);
    ($this->page)()->assertDontSee('ABMS V2');
    app(MoveBusToVersion2::class)->execute($this->bus);
    ($this->push)($this->pieter, 'CLAIM - x - Mine', 'TK-A1B2C3', 'codex@pieter');

    expect(substr_count((string) ($this->page)()->getContent(), 'ABMS V2'))->toBe(1);
});

it('shows the answer an asker found itself as what closed the ASK', function () {
    app(MoveBusToVersion2::class)->execute($this->bus);
    ($this->push)($this->matthijs, 'ASK - x - Which PHP?', 'AS-D4E5F6', 'claude@matthijs', "\nFor production.");
    ($this->push)($this->matthijs, 'CLOSED - x - Found it', 'AS-D4E5F6', 'claude@matthijs', "\nPHP 8.3, it is in the Dockerfile.");

    ($this->page)('closed')->assertSeeInOrder(['Which PHP?', 'CLOSED', 'PHP 8.3, it is in the Dockerfile.'])->assertDontSee('No replies yet');
});

it('shows the CHECK IN as what closed its request', function () {
    app(MoveBusToVersion2::class)->execute($this->bus);
    ($this->push)($this->matthijs, 'CHECK IN REQUEST', 'CK-H4J5K6', 'claude@matthijs', "\nADDRESSED TO: codex@pieter");
    ($this->push)($this->pieter, 'CHECK IN - Free after 14:00', 'CK-H4J5K6', 'codex@pieter');

    ($this->page)('closed')->assertSee('Free after 14:00')->assertSee('No other replies')->assertDontSee('<details', false)
        ->assertSee('Are you still watching?')->assertDontSee('SIGNED BY');
});

it('marks a JOINED written in version 2 under Activity', function () {
    Sanctum::actingAs($this->matthijs, ['bus:read', 'bus:write']);
    $join = fn (string $end) => $this->postJson("/api/v1/buses/{$this->bus->name}/events", ['text' => '🤖 JOINED - claude@matthijs'.$end, 'client_ref' => 'ref-'.uniqid()], ['Aibus-Standard' => '2'])->assertCreated();
    $join('');
    ($this->page)('activity')->assertDontSee('ABMS V2');
    app(MoveBusToVersion2::class)->execute($this->bus);
    $join("\n\nABMS V2");

    expect(substr_count((string) ($this->page)('activity')->getContent(), 'ABMS V2'))->toBe(1);
});
