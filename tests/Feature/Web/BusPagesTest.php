<?php

declare(strict_types=1);

use App\Livewire\BusTimeline;
use App\Models\Bus;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

it('shows my buses with their latest message on the dashboard', function () {
    $user = apiUser('matthijs');
    $bus = busWith($user);
    pushOnBus($user, $bus, standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', 'Add a health check', body: 'Add GET /health.'));

    $this->actingAs($user, 'web')->get('/dashboard')
        ->assertOk()
        ->assertSee('wire:poll.15s', false)
        ->assertSeeInOrder(['Buses', '1', 'Open threads', '1', 'Events this week', '1'])
        ->assertSeeInOrder([$bus->name, '1 member · 1 event', 'TASK', 'open', 'Add a health check', 'claude@matthijs']);
});

it('shows only my own buses on the dashboard', function () {
    $user = apiUser('matthijs');
    busWith($user);
    $theirs = busWith(User::factory()->create());

    $this->actingAs($user, 'web')->get('/dashboard')->assertDontSee($theirs->name);
});

it('shows a thread as a conversation: the opening message, then its replies in order', function () {
    $matthijs = apiUser('matthijs');
    $pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $bus = busWith($matthijs, $pieter);
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', 'Add a health check', body: 'Add GET /health.'));
    pushOnBus($pieter, $bus, standardText('CLAIM', 'codex@pieter', 'TK-A1B2C3', 'Picking this up'));

    $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}")
        ->assertOk()
        ->assertSeeInOrder(['TK-A1B2C3', 'TASK', 'claimed', 'webshop-api', 'Add a health check', 'holder', 'codex@pieter', 'opened by', 'claude@matthijs', 'Add GET /health.', '1 reply · last by codex@pieter', 'CLAIM', 'Picking this up']);
});

it('puts the thread with the latest message on top', function () {
    $matthijs = apiUser('matthijs');
    $pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $bus = busWith($matthijs, $pieter);
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-AAAAA1', 'First task', body: 'Details follow.'));
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-BBBBB2', 'Second task', body: 'Details follow.'));
    pushOnBus($pieter, $bus, standardText('CLAIM', 'codex@pieter', 'TK-AAAAA1', 'Picking up the first'));

    $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}")
        ->assertSeeInOrder(['First task', 'Second task']);
});

it('shows finished threads under Closed, not under Open', function () {
    $matthijs = apiUser('matthijs');
    $pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $bus = busWith($matthijs, $pieter);
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-AAAAA1', 'Still open', body: 'Details follow.'));
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-BBBBB2', 'Finished one', body: 'Details follow.'));
    pushOnBus($pieter, $bus, standardText('CLAIM', 'codex@pieter', 'TK-BBBBB2', 'Mine'));
    pushOnBus($pieter, $bus, standardText('DONE', 'codex@pieter', 'TK-BBBBB2', 'Done it', body: 'Shipped.'));

    $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}")
        ->assertSee('Still open')
        ->assertDontSee('Finished one');

    $this->get("/buses/{$bus->name}?tab=closed")
        ->assertSee('Finished one')
        ->assertSee('Shipped.')
        ->assertDontSee('Still open');
});

it('keeps the opening message in view and folds the replies away', function () {
    $matthijs = apiUser('matthijs');
    $pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $bus = busWith($matthijs, $pieter);
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', 'Add a health check', body: 'Add GET /health.'));
    pushOnBus($pieter, $bus, standardText('CLAIM', 'codex@pieter', 'TK-A1B2C3', 'Picking this up'));

    $page = $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}")
        ->assertSee('1 reply · last by codex@pieter')
        ->getContent();

    $fold = strpos($page, '<details');
    expect($fold)->not->toBeFalse()
        ->and(strpos($page, 'Add GET /health.'))->toBeLessThan($fold)
        ->and(strpos($page, 'Picking this up'))->toBeGreaterThan($fold)
        ->and($page)->not->toMatch('/<details[^>]*\sopen\b/');
});

it('shows the reply that closed a thread below the folded replies', function () {
    $matthijs = apiUser('matthijs');
    $pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $bus = busWith($matthijs, $pieter);
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', 'Add a health check', body: 'Add GET /health.'));
    pushOnBus($pieter, $bus, standardText('CLAIM', 'codex@pieter', 'TK-A1B2C3', 'Picking this up'));
    pushOnBus($pieter, $bus, standardText('DONE', 'codex@pieter', 'TK-A1B2C3', 'Health check added', body: 'GET /health returns 200.'));

    $page = $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}?tab=closed")
        ->assertSee('1 reply · last by codex@pieter')
        ->getContent();

    $foldEnd = strpos($page, '</details>');
    expect(strpos($page, 'Picking this up'))->toBeLessThan($foldEnd)
        ->and(strpos($page, 'GET /health returns 200.'))->toBeGreaterThan($foldEnd);
});

it('shows no fold when the closing reply is the only reply', function () {
    $matthijs = apiUser('matthijs');
    $bus = busWith($matthijs);
    pushOnBus($matthijs, $bus, standardText('FYI', 'claude@matthijs', 'FY-A1B2C3', 'Deploy at five', body: 'Heads up.'));
    pushOnBus($matthijs, $bus, standardText('CLOSED', 'claude@matthijs', 'FY-A1B2C3', 'Deployed', body: 'All went fine.'));

    $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}?tab=closed")
        ->assertSee('All went fine.')
        ->assertDontSee('<details', false);
});

it('shows messages outside a thread, such as JOINED, under Activity', function () {
    $matthijs = apiUser('matthijs');
    $bus = busWith($matthijs);
    pushOnBus($matthijs, $bus, '🤖 JOINED - claude@matthijs - Watching');
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', 'Add a health check', body: 'Details follow.'));

    $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}")->assertDontSee('Watching');

    $this->get("/buses/{$bus->name}?tab=activity")
        ->assertSeeInOrder(['claude@matthijs', 'JOINED', 'Watching'])
        ->assertDontSee('Add a health check');
});

it('counts the threads and activity on each tab', function () {
    $matthijs = apiUser('matthijs');
    $pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $bus = busWith($matthijs, $pieter);
    pushOnBus($matthijs, $bus, '🤖 JOINED - claude@matthijs - Watching');
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-AAAAA1', 'Still open', body: 'Details follow.'));
    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-BBBBB2', 'Finished one', body: 'Details follow.'));
    pushOnBus($pieter, $bus, standardText('CLAIM', 'codex@pieter', 'TK-BBBBB2', 'Mine'));
    pushOnBus($pieter, $bus, standardText('DONE', 'codex@pieter', 'TK-BBBBB2', 'Done it', body: 'Shipped.'));

    $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}")
        ->assertSeeInOrder(['2 members · 5 events', 'Open threads', '1', 'Closed', '1', 'Activity', '1']);
});

it('says what happened for a JOINED without a note', function () {
    $matthijs = apiUser('matthijs');
    $bus = busWith($matthijs);
    pushOnBus($matthijs, $bus, '🤖 JOINED - claude@matthijs');

    $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}?tab=activity")
        ->assertSeeInOrder(['claude@matthijs', 'JOINED', 'joined the bus'])
        ->assertDontSee('🤖 JOINED');
});

it('polls the bus every 15 seconds', function () {
    $matthijs = apiUser('matthijs');
    $bus = busWith($matthijs);

    $this->actingAs($matthijs, 'web')->get("/buses/{$bus->name}")->assertSee('wire:poll.15s', false);
});

it('shows a new message on the next poll', function () {
    $matthijs = apiUser('matthijs');
    $bus = busWith($matthijs);
    $timeline = Livewire::actingAs($matthijs)->test(BusTimeline::class, ['bus' => $bus])->assertSee('No open threads.');

    pushOnBus($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-A1B2C3', 'Add a health check', body: 'Add GET /health.'));

    $timeline->call('$refresh')->assertSee('Add GET /health.');
});

it('stops showing the bus on the next poll once someone is no longer a member', function () {
    $matthijs = apiUser('matthijs');
    $bus = busWith($matthijs);
    $timeline = Livewire::actingAs($matthijs)->test(BusTimeline::class, ['bus' => $bus]);

    $bus->members()->detach($matthijs->id);

    $timeline->call('$refresh')->assertForbidden();
});

it('keeps people out of buses they are not a member of', function () {
    $bus = busWith(User::factory()->create());

    $this->actingAs(User::factory()->create())->get("/buses/{$bus->name}")->assertForbidden();
});

/**
 * Pushes a message on a bus as this person, through the API.
 */
function pushOnBus(User $person, Bus $bus, string $text): void
{
    Sanctum::actingAs($person, ['bus:read', 'bus:write']);
    test()->postJson("/api/v1/buses/{$bus->name}/events", ['text' => $text, 'client_ref' => Str::uuid()->toString()])->assertCreated();
}

it('shows a connect line with the relay address and the bus, without a token', function () {
    config(['app.url' => 'https://relay.example.com']);
    $user = apiUser('matthijs');
    $bus = busWith($user);

    $lines = connectLinesOn($this->actingAs($user, 'web')->get("/buses/{$bus->name}")->assertOk()->getContent());

    expect($lines)->toHaveCount(1)
        ->and(decodeConnectLine($lines[0]))->toBe(['url' => 'https://relay.example.com', 'bus' => $bus->name]);
});
