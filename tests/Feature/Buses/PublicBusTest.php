<?php

declare(strict_types=1);

use App\Models\Bus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('gives everyone with an account a public bus over the API, without being added', function () {
    $anna = apiUser('anna');
    $public = Bus::factory()->public()->create(['name' => 'everyone']);
    Bus::factory()->create(['name' => 'closed']);
    busWith($anna)->update(['name' => 'team']);

    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.buses', ['everyone', 'team']);
    $this->getJson('/api/v1/buses')->assertOk()->assertJsonPath('data.*.name', ['everyone', 'team']);

    $this->postJson('/api/v1/buses/everyone/events', ['text' => standardText('TASK', 'claude@anna', 'TK-A1B2C3', body: 'Do it.'), 'client_ref' => 'a'])->assertCreated();
    $this->getJson('/api/v1/buses/everyone/events')->assertOk()->assertJsonPath('data.0.id', 'TK-A1B2C3');
    expect($public->members()->count())->toBe(0);
});

it('lists a public bus once for someone who is also a member', function () {
    busWith(apiUser('anna'))->update(['name' => 'team', 'is_public' => true]);

    $this->getJson('/api/v1/me')->assertJsonPath('data.buses', ['team']);
    $this->getJson('/api/v1/buses')->assertJsonCount(1, 'data');
});

it('still keeps people off a bus that is not public', function () {
    apiUser('anna');
    Bus::factory()->create(['name' => 'closed']);

    $this->getJson('/api/v1/buses/closed/events')->assertForbidden();
    $this->postJson('/api/v1/buses/closed/events', ['text' => '🤖 JOINED - claude@anna', 'client_ref' => 'a'])->assertForbidden();
});

it('shows a public bus on the website to everyone with an account, and to nobody else', function () {
    $bus = Bus::factory()->public()->create(['name' => 'everyone']);
    Bus::factory()->create(['name' => 'closed']);

    $this->get('/buses/everyone')->assertRedirect('/login');

    $this->actingAs(User::factory()->create());
    $this->get('/dashboard')->assertOk()->assertSee('everyone')->assertSee('Public')->assertDontSee('closed');
    $this->get('/buses/everyone')->assertOk()->assertSee('Public');
    $this->get('/buses/closed')->assertForbidden();

    $timeline = Livewire::test('bus-timeline', ['bus' => $bus])->assertOk();
    $bus->update(['is_public' => false]);
    $timeline->call('$refresh')->assertForbidden();
});

it('makes a bus public and members only again, and keeps its members', function () {
    $member = User::factory()->create();
    $bus = busWith($member);
    $bus->update(['name' => 'team']);

    $this->actingAs($this->admin)->put('/admin/buses/team/visibility', ['public' => '1'])
        ->assertRedirect('/admin/buses?bus=team')
        ->assertSessionHas('status', 'Bus team is public: everyone with an account can read it and post on it.');
    expect($bus->fresh()->is_public)->toBeTrue();

    $this->put('/admin/buses/team/visibility', ['public' => '0'])
        ->assertRedirect('/admin/buses?bus=team')
        ->assertSessionHas('status', 'Bus team is only for its members.');
    expect($bus->fresh()->is_public)->toBeFalse()
        ->and($bus->fresh()->hasMember($member))->toBeTrue();
});

it('needs to know which of the two', function () {
    Bus::factory()->public()->create(['name' => 'team']);

    $this->actingAs($this->admin)->put('/admin/buses/team/visibility')->assertSessionHasErrors('public');

    expect(Bus::query()->sole()->is_public)->toBeTrue();
});

it('lets only admins with strong authentication make a bus public', function () {
    $bus = busWith($member = User::factory()->withTwoFactor()->create());
    $path = "/admin/buses/{$bus->name}/visibility";

    $this->put($path, ['public' => '1'])->assertRedirect('/login');
    $this->actingAs($member)->put($path, ['public' => '1'])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->put($path, ['public' => '1'])->assertRedirect('/settings/security');

    expect($bus->fresh()->is_public)->toBeFalse();
});

it('makes a new bus for its members only, or public when asked', function () {
    $this->actingAs($this->admin)->post('/admin/buses', ['name' => 'team'])->assertSessionHasNoErrors();
    $this->post('/admin/buses', ['name' => 'everyone', 'public' => '1'])->assertSessionHasNoErrors();

    expect(Bus::query()->where('is_public', true)->pluck('name')->all())->toBe(['everyone']);
});

it('offers to make a bus public, or members only again, with the right value', function (bool $isPublic, string $button, string $value) {
    Bus::factory()->create(['name' => 'team', 'is_public' => $isPublic]);

    $this->actingAs($this->admin)->get('/admin/buses?bus=team')->assertOk()->assertSeeInOrder([
        'name="public" value="1"', // The checkbox of a new bus.
        'data-dialog-open="bus-visibility"', $button,
        'id="bus-visibility"', '/admin/buses/team/visibility', 'name="_method" value="PUT"',
        '<input type="hidden" name="public" value="'.$value.'">', $button,
    ], false);
})->with([
    'members only' => [false, 'Make public', '1'],
    'public' => [true, 'Make members only', '0'],
]);

it('warns an admin when anyone can make an account', function (bool $isPublic, string $warning) {
    Bus::factory()->create(['name' => 'team', 'is_public' => $isPublic]);
    $this->actingAs($this->admin);

    config()->set('relay.registration', true);
    $this->get('/admin/buses?bus=team')->assertOk()->assertSeeInOrder(['Public: everyone', 'People can make an account themselves', 'Who can use it', $warning])
        ->{$isPublic ? 'assertSee' : 'assertDontSee'}('can read this bus.');

    config()->set('relay.registration', false);
    $this->get('/admin/buses?bus=team')->assertOk()->assertDontSee('People can make an account themselves');
})->with([
    'before it is public' => [false, 'can then read this bus'],
    'while it is public' => [true, 'can read this bus.'],
]);

it('counts the buses someone can use in the menu', function () {
    $anna = User::factory()->create();
    busWith($anna);
    Bus::factory()->public()->create();
    Bus::factory()->count(2)->create();

    $page = $this->actingAs($anna)->get('/settings/account')->assertOk()->getContent();

    expect(preg_replace('/\s+/', ' ', strip_tags((string) $page)))->toContain('Dashboard2 ');
});

it('keeps the buses there are for their members only when migrating', function () {
    $migration = require database_path('migrations/2026_12_30_000001_add_public_buses.php');
    $migration->down();
    DB::table('buses')->insert(['name' => 'team', 'standard' => 2]);

    $migration->up();

    expect(Bus::query()->sole()->is_public)->toBeFalse();
});
