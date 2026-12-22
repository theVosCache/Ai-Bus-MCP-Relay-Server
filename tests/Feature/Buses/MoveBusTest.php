<?php

declare(strict_types=1);

use App\Actions\Buses\MoveBusToVersion2;
use App\Models\Bus;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use TheVosCache\McpSuite\Abms\Version;

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create(['handle' => 'matthijs']);
    $this->pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $this->bus = busWith($this->admin, $this->pieter);
    $this->bus->update(['name' => 'team']);
    $this->push = function (User $user, string $text) {
        Sanctum::actingAs($user, ['bus:read', 'bus:write']);

        return $this->postJson('/api/v1/buses/team/events', ['text' => $text, 'client_ref' => 'ref-'.uniqid()], ['Aibus-Standard' => '2']);
    };
    $this->v1 = fn (User $user, string $line, string $writer, string $id, string $more = '') => ($this->push)($user, "🤖 {$line}{$more}\n\nSIGNED BY: Name ({$writer}) - {$id}")->assertCreated();
    $this->v2 = fn (User $user, string $line, string $writer, string $id) => ($this->push)($user, "🤖 {$line}\nThe body.\n\nSIGNED BY: Name ({$writer}) - {$id} - ABMS V2");
    $this->item = fn (string $id) => $this->bus->items()->where('item_id', $id)->sole();
});

it('goes on with open version 1 threads after the move', function () {
    ($this->v1)($this->admin, 'TASK - x - A task', 'claude@matthijs', 'TK-A1B2C3', "\nDo it.");
    ($this->v1)($this->pieter, 'CLAIM - x - Mine', 'codex@pieter', 'TK-A1B2C3');
    foreach (['PR-AAAAA1', 'PR-AAAAA2', 'PR-AAAAA3'] as $id) {
        ($this->v1)($this->admin, 'PR - x - Add it', 'claude@matthijs', $id, "\nLook.\nREFS:\n- https://example.com/pull/1");
    }
    ($this->v1)($this->pieter, 'APPROVED - x - Good', 'codex@pieter', 'PR-AAAAA2');
    ($this->v1)($this->pieter, 'APPROVED - x - Good', 'codex@pieter', 'PR-AAAAA3');
    ($this->v1)($this->pieter, 'APPROVED - x - Good', 'hermes@pieter', 'PR-AAAAA3');
    expect(($this->item)('PR-AAAAA1')->reviewers)->toBeNull();

    expect(app(MoveBusToVersion2::class)->execute($this->bus))->toBeTrue()
        ->and($this->bus->fresh()->standard)->toBe(Version::V2)
        ->and(($this->item)('TK-A1B2C3')->holder)->toBe('codex@pieter')
        ->and(($this->item)('TK-A1B2C3')->reviewers)->toBeNull();
    foreach (['PR-AAAAA1' => [], 'PR-AAAAA2' => ['codex@pieter'], 'PR-AAAAA3' => ['codex@pieter', 'hermes@pieter']] as $id => $places) {
        expect(($this->item)($id)->reviewers)->toBe(1)->and(($this->item)($id)->places)->toBe($places);
    }

    ($this->v2)($this->pieter, 'DONE - x - Finished', 'codex@pieter', 'TK-A1B2C3')->assertCreated();
    ($this->v2)($this->pieter, 'CLAIM - x - Reviewing', 'codex@pieter', 'PR-AAAAA1')->assertCreated();
    ($this->v2)($this->pieter, 'CLAIM - x - Reviewing', 'hermes@pieter', 'PR-AAAAA2')->assertUnprocessable()->assertJsonPath('problems', ['This PR asked for 1 reviewer and has it: codex@pieter.']);
    ($this->v2)($this->pieter, 'MERGED - x - Merged', 'hermes@pieter', 'PR-AAAAA3')->assertCreated();
    expect(($this->item)('TK-A1B2C3')->state)->toBe('done')->and(($this->item)('PR-AAAAA3')->state)->toBe('merged');
});

it('finishes requests that were answered already, and leaves finished threads alone', function () {
    ($this->v1)($this->admin, 'CHECK IN REQUEST', 'claude@matthijs', 'CK-H4J5K6', "\nADDRESSED TO: codex@pieter");
    ($this->v1)($this->pieter, 'CHECK IN', 'codex@pieter', 'CK-H4J5K6');
    ($this->v1)($this->admin, 'FYI - x - Read this', 'claude@matthijs', 'FY-G7H8J9');
    ($this->v1)($this->admin, 'CLOSED - x - Old', 'claude@matthijs', 'FY-G7H8J9');
    $closed = ($this->item)('FY-G7H8J9')->finished_at;

    $this->travel(1)->hour();
    app(MoveBusToVersion2::class)->execute($this->bus);

    expect(($this->item)('CK-H4J5K6')->finished_at)->not->toBeNull()
        ->and(($this->item)('FY-G7H8J9')->finished_at->equalTo($closed))->toBeTrue();
});

it('moves only the chosen bus, and only once', function () {
    $other = Bus::factory()->create();

    expect(app(MoveBusToVersion2::class)->execute($this->bus))->toBeTrue()
        ->and(app(MoveBusToVersion2::class)->execute($this->bus))->toBeFalse()
        ->and($other->fresh()->standard)->toBe(Version::V1);
});

it('lets an admin move a bus once they say everyone has updated', function () {
    $this->actingAs($this->admin, 'web')->get('/admin/buses?bus=team')->assertOk()->assertSee('Version 1')->assertSee('0.6.0 or newer');

    $this->put('/admin/buses/team/standard')->assertSessionHasErrorsIn('move-team', 'updated');
    expect($this->bus->fresh()->standard)->toBe(Version::V1);

    $this->put('/admin/buses/team/standard', ['updated' => '1'])
        ->assertRedirect('/admin/buses?bus=team')
        ->assertSessionHas('status', 'Bus team is on version 2 of the message standard.');
    expect($this->bus->fresh()->standard)->toBe(Version::V2);

    $this->get('/admin/buses?bus=team')->assertOk()->assertSee('Version 2')->assertDontSee('Move to version 2');
});

it('lets nobody else move a bus', function () {
    $this->actingAs($this->pieter, 'web')->put('/admin/buses/team/standard', ['updated' => '1'])->assertForbidden();
    auth('web')->logout();
    $this->put('/admin/buses/team/standard', ['updated' => '1'])->assertRedirect('/login');

    expect($this->bus->fresh()->standard)->toBe(Version::V1);
});

it('moves a bus from the command line, after a question', function () {
    $this->artisan('relay:bus-standard', ['bus' => 'team', 'standard' => '2'])
        ->expectsConfirmation('Everyone on team needs aibus 0.6.0 or newer, and the bus cannot go back to version 1. Move it?', 'no')
        ->assertFailed();
    expect($this->bus->fresh()->standard)->toBe(Version::V1);

    $this->artisan('relay:bus-standard', ['bus' => 'team', 'standard' => '2', '--force' => true])
        ->expectsOutputToContain('Bus team is on version 2 of the message standard.')
        ->assertSuccessful();
    expect($this->bus->fresh()->standard)->toBe(Version::V2);

    $this->artisan('relay:bus-standard', ['bus' => 'team', 'standard' => '1', '--force' => true])->expectsOutputToContain('A bus only goes to version 2')->assertFailed();
    $this->artisan('relay:bus-standard', ['bus' => 'nothere', 'standard' => '2', '--force' => true])->expectsOutputToContain("There is no bus 'nothere'")->assertFailed();
});

it('makes a new bus on version 2, or on version 1 when asked', function () {
    $this->actingAs($this->admin, 'web')->post('/admin/buses', ['name' => 'new'])->assertSessionHasNoErrors();
    $this->post('/admin/buses', ['name' => 'older', 'standard' => '1'])->assertSessionHasNoErrors();
    $this->post('/admin/buses', ['name' => 'wrong', 'standard' => '3'])->assertSessionHasErrors('standard');

    expect(Bus::where('name', 'new')->sole()->standard)->toBe(Version::V2)
        ->and(Bus::where('name', 'older')->sole()->standard)->toBe(Version::V1);
});

it('does not undo the versions while a bus is on version 2: old clients would lose its messages', function () {
    $migration = require database_path('migrations/2026_12_22_000001_add_the_standard_version_to_buses.php');
    app(MoveBusToVersion2::class)->execute($this->bus);

    expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'team is on version 2 of the message standard')
        ->and($this->bus->fresh()->standard)->toBe(Version::V2);

    $this->bus->delete();
    $migration->down();
    expect(Schema::hasColumn('buses', 'standard'))->toBeFalse()->and(Schema::hasColumn('bus_items', 'places'))->toBeFalse();
    $migration->up();
});
