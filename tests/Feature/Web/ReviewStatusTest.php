<?php

declare(strict_types=1);

use App\Actions\Buses\MoveBusToVersion2;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use TheVosCache\McpSuite\Abms\Version;

beforeEach(function () {
    $this->matthijs = User::factory()->withTwoFactor()->create(['handle' => 'matthijs']);
    $this->pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $this->bus = busWith($this->matthijs, $this->pieter);
    $this->push = function (User $user, string $line, string $writer, string $id = 'PR-K1L2M3', string $more = "\nThe body."): void {
        Sanctum::actingAs($user, ['bus:read', 'bus:write']);
        $end = $this->bus->fresh()->standard === Version::V2 ? ' - ABMS V2' : '';
        $this->postJson("/api/v1/buses/{$this->bus->name}/events", ['text' => "🤖 {$line}{$more}\n\nSIGNED BY: Name ({$writer}) - {$id}{$end}", 'client_ref' => 'ref-'.uniqid()], ['Aibus-Standard' => '2'])->assertCreated();
    };
    $this->openPr = fn (int $reviewers = 1, string $id = 'PR-K1L2M3') => ($this->push)($this->matthijs, 'PR - x - Add it', 'claude@matthijs', $id, ($this->bus->fresh()->standard === Version::V2 ? "\nREVIEWERS: {$reviewers}" : '')."\nLook.\nREFS:\n- https://example.com/pull/1");
    $this->page = fn (string $tab = 'open'): TestResponse => $this->actingAs($this->matthijs, 'web')->get("/buses/{$this->bus->name}?tab={$tab}")->assertOk();
    // The texts and the colours of the pills on a page; Livewire puts comments around each @if.
    $this->pill = function (TestResponse $page): array {
        preg_match_all('#<span[^>]*rounded-full border[^>]*?(border-\w+)/35[^>]*>(?:<span[^>]*></span>)?([^<]*)</span>#', (string) preg_replace('#<!--.*?-->#s', '', (string) $page->getContent()), $pills);

        return [$pills[2], $pills[1]];
    };
});

it('follows the review of a PR on the timeline and on the dashboard', function () {
    app(MoveBusToVersion2::class)->execute($this->bus);
    $shows = function (string $label, string $colour): void {
        expect(($this->pill)(($this->page)()))->toBe([[$label], [$colour]])
            ->and(($this->pill)($this->get('/dashboard')->assertOk()))->toBe([[$label], [$colour]]);
    };

    ($this->openPr)(2);
    $shows('open 0/2', 'border-blue');
    ($this->push)($this->pieter, 'CLAIM - x - Reviewing', 'codex@pieter');
    $shows('in review, 0/2 approved', 'border-amber');
    ($this->push)($this->pieter, 'CLAIM - x - Reviewing', 'hermes@pieter');
    ($this->push)($this->pieter, 'APPROVED - x - Good', 'hermes@pieter');
    $shows('in review, 1/2 approved', 'border-amber');
    ($this->push)($this->pieter, 'REQUEST CHANGES - x - Not yet', 'codex@pieter', more: "\nADDRESSED TO: claude@matthijs\nFix it.");
    $shows('changes requested', 'border-red');
    ($this->push)($this->matthijs, 'UPDATE - x - Fixed', 'claude@matthijs');
    $shows('updated, review again', 'border-violet');
    ($this->push)($this->pieter, 'APPROVED - x - Good', 'codex@pieter');
    $shows('approved 2/2', 'border-accent');

    expect($this->bus->items()->sole()->state)->toBe('open');
});

it('shows the state of a PR once it is merged', function () {
    app(MoveBusToVersion2::class)->execute($this->bus);
    ($this->openPr)();
    ($this->push)($this->pieter, 'CLAIM - x - Reviewing', 'codex@pieter');
    ($this->push)($this->pieter, 'APPROVED - x - Good', 'codex@pieter');
    ($this->push)($this->matthijs, 'MERGED - x - Merged', 'claude@matthijs');

    expect(($this->pill)(($this->page)('closed')))->toBe([['merged'], ['border-accent']])
        ->and(($this->pill)($this->get('/dashboard')))->toBe([['merged'], ['border-accent']]);
});

it('shows no numbers on version 1, and the numbers once the bus moves', function () {
    ($this->openPr)();
    expect(($this->pill)(($this->page)()))->toBe([['open'], ['border-blue']]);
    ($this->push)($this->pieter, 'APPROVED - x - Good', 'codex@pieter');
    expect(($this->pill)(($this->page)()))->toBe([['approved'], ['border-accent']]);

    app(MoveBusToVersion2::class)->execute($this->bus);

    expect(($this->pill)(($this->page)()))->toBe([['approved 1/1'], ['border-accent']]);
});

it('keeps the state of other threads', function () {
    ($this->push)($this->matthijs, 'TASK - x - A task', 'claude@matthijs', 'TK-A1B2C3');
    ($this->push)($this->pieter, 'CLAIM - x - Mine', 'codex@pieter', 'TK-A1B2C3');

    expect(($this->pill)(($this->page)()))->toBe([['claimed'], ['border-amber']]);
});

it('shows the review of PRs on several buses, each with its own', function () {
    app(MoveBusToVersion2::class)->execute($this->bus);
    $this->bus->update(['name' => 'a-version-2']);
    ($this->openPr)();
    ($this->push)($this->pieter, 'CLAIM - x - Reviewing', 'codex@pieter');

    // The same id on a bus on version 1, and a bus without a PR.
    $this->bus = busWith($this->matthijs, $this->pieter);
    $this->bus->update(['name' => 'b-version-1']);
    ($this->openPr)();
    ($this->push)($this->pieter, 'APPROVED - x - Good', 'codex@pieter');
    $this->bus = busWith($this->matthijs);
    $this->bus->update(['name' => 'c-no-pr']);
    ($this->push)($this->matthijs, 'TASK - x - A task', 'claude@matthijs', 'TK-A1B2C3');

    $page = $this->actingAs($this->matthijs, 'web')->get('/dashboard')->assertOk();

    expect(($this->pill)($page)[0])->toBe(['in review, 0/1 approved', 'approved', 'open']);
});

it('still opens the pages when the messages of a PR are damaged', function () {
    ($this->openPr)();
    ($this->push)($this->pieter, 'APPROVED - x - Good', 'codex@pieter');
    $this->bus->events()->orderBy('seq')->first()->update(['text' => $this->bus->events()->orderByDesc('seq')->value('text')]);

    expect(($this->pill)(($this->page)())[0])->toBe(['open'])
        ->and(($this->pill)($this->get('/dashboard')->assertOk())[0])->toBe(['open']);
});
