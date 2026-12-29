<?php

declare(strict_types=1);

use App\Actions\Users\RemoveAdmin;
use App\Models\Bus;
use App\Models\BusEvent;
use App\Models\BusItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('keeps people who are not admins out', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())->get('/admin/users')->assertForbidden();
    $this->get('/admin/buses')->assertForbidden();
});

it('asks an admin for strong authentication first', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertRedirect('/settings/security');
});

it('lets an admin in without strong authentication when the app runs locally', function () {
    app()->detectEnvironment(fn (): string => 'local');

    $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertOk();
});

it('adds a person, who gets a link to set a password', function () {
    Notification::fake();
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($admin->email);
    $this->post('/admin/users', ['name' => 'Pieter', 'email' => 'pieter@example.com', 'handle' => 'pieter'])
        ->assertRedirect('/admin/users')
        ->assertSessionHasNoErrors();

    $pieter = User::where('handle', 'pieter')->sole();
    expect($pieter->is_admin)->toBeFalse();
    Notification::assertSentTo($pieter, ResetPassword::class);
});

it('refuses a bad or taken handle', function (string $handle) {
    $admin = User::factory()->admin()->withTwoFactor()->create(['handle' => 'admin']);

    $this->actingAs($admin)->post('/admin/users', ['name' => 'X', 'email' => 'x@example.com', 'handle' => $handle])
        ->assertSessionHasErrors('handle');
})->with(['Pieter', '9lives', 'admin']);

it('makes a person an admin, who then gets in', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $pieter = User::factory()->withTwoFactor()->create(['name' => 'Pieter']);
    $sanne = User::factory()->create();

    $this->actingAs($admin)->put("/admin/users/{$pieter->id}/admin")
        ->assertRedirect('/admin/users')
        ->assertSessionHas('status', 'Pieter is an admin now.');

    expect($pieter->fresh()->is_admin)->toBeTrue()
        ->and($sanne->fresh()->is_admin)->toBeFalse();
    $this->actingAs($pieter->fresh())->get('/admin/users')->assertOk();
});

it('offers to make someone an admin only for people who are not', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $pieter = User::factory()->create();

    $this->actingAs($admin)->get('/admin/users')
        ->assertOk()
        ->assertSeeInOrder(["data-dialog-open=\"make-admin-{$pieter->id}\"", "id=\"make-admin-{$pieter->id}\"", "/admin/users/{$pieter->id}/admin", 'name="_method" value="PUT"'], false)
        ->assertDontSee("make-admin-{$admin->id}")
        ->assertDontSee("/admin/users/{$admin->id}/admin");
});

it('makes another admin a normal user again, who then no longer gets in', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $pieter = User::factory()->admin()->withTwoFactor()->create(['name' => 'Pieter']);
    $sanne = User::factory()->admin()->create();

    $this->actingAs($admin)->delete("/admin/users/{$pieter->id}/admin")
        ->assertRedirect('/admin/users')
        ->assertSessionHas('status', 'Pieter is not an admin any more.');

    expect($pieter->fresh()->is_admin)->toBeFalse()
        ->and($admin->fresh()->is_admin)->toBeTrue()
        ->and($sanne->fresh()->is_admin)->toBeTrue();
    $this->actingAs($pieter->fresh())->get('/admin/users')->assertForbidden();
});

it('never lets an admin take it from themselves', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin)->delete("/admin/users/{$admin->id}/admin")->assertForbidden();

    expect($admin->fresh()->is_admin)->toBeTrue();
});

it('leaves an admin when two take it from each other at the same moment', function () {
    [$anna, $bram] = User::factory()->count(2)->admin()->create();
    $bramAsLoadedBefore = User::query()->findOrFail($bram->id);

    resolve(RemoveAdmin::class)->execute($bram, $anna);

    expect(fn () => resolve(RemoveAdmin::class)->execute($anna, $bramAsLoadedBefore))->toThrow(AuthorizationException::class)
        ->and($anna->fresh()->is_admin)->toBeTrue();
});

it('offers to take it away only for other admins', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $sanne = User::factory()->admin()->create();
    $pieter = User::factory()->create();

    $this->actingAs($admin)->get('/admin/users')
        ->assertOk()
        ->assertSeeInOrder(["data-dialog-open=\"remove-admin-{$sanne->id}\"", "id=\"remove-admin-{$sanne->id}\"", "/admin/users/{$sanne->id}/admin", 'name="_method" value="DELETE"'], false)
        ->assertDontSee("remove-admin-{$admin->id}")
        ->assertDontSee("remove-admin-{$pieter->id}");
});

it('lets only admins with strong authentication take it away', function () {
    $sanne = User::factory()->admin()->create();
    $path = "/admin/users/{$sanne->id}/admin";

    $this->delete($path)->assertRedirect('/login');
    $this->actingAs(User::factory()->withTwoFactor()->create())->delete($path)->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->delete($path)->assertRedirect('/settings/security');

    expect($sanne->fresh()->is_admin)->toBeTrue();
});

it('says on the people page whether people can make an account themselves', function (bool $open, string $text) {
    config()->set('relay.registration', $open);

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create())->get('/admin/users')->assertOk()->assertSee($text);
})->with([
    'registration on' => [true, 'others can make an account themselves'],
    'registration off' => [false, 'People only come in through here'],
]);

it('lets only admins with strong authentication make someone an admin', function () {
    $pieter = User::factory()->withTwoFactor()->create();
    $path = "/admin/users/{$pieter->id}/admin";

    $this->put($path)->assertRedirect('/login');
    $this->actingAs($pieter)->put($path)->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->put($path)->assertRedirect('/settings/security');

    expect($pieter->fresh()->is_admin)->toBeFalse();
});

it('creates a bus and manages its members', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $pieter = User::factory()->create(['handle' => 'pieter']);

    $this->actingAs($admin)->post('/admin/buses', ['name' => 'team'])->assertRedirect('/admin/buses?bus=team');
    $bus = Bus::where('name', 'team')->sole();

    $this->post("/admin/buses/{$bus->name}/members", ['handle' => 'pieter'])->assertRedirect('/admin/buses?bus=team');
    expect($bus->hasMember($pieter))->toBeTrue();

    $this->post("/admin/buses/{$bus->name}/members", ['handle' => 'nobody'])->assertSessionHasErrors('handle');

    $this->delete("/admin/buses/{$bus->name}/members/{$pieter->id}")->assertRedirect('/admin/buses?bus=team');
    expect($bus->fresh()->hasMember($pieter))->toBeFalse();

    $this->get('/admin/buses')->assertOk()->assertSee('team');
    $this->get('/admin/buses?bus=team')->assertOk()->assertSeeInOrder(['team', 'Members can read', 'Add member', 'Delete this bus']);
});

it('suggests the people who are not on the bus yet', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $pieter = User::factory()->create(['handle' => 'pieter']);
    $sanne = User::factory()->create(['handle' => 'sanne', 'name' => 'Sanne Smit']);
    Bus::factory()->create(['name' => 'team'])->members()->attach($pieter);
    Bus::factory()->create(['name' => 'other'])->members()->attach($sanne);

    $this->actingAs($admin)->get('/admin/buses?bus=team')
        ->assertOk()
        ->assertSeeInOrder(['list="people-to-add"', '<datalist id="people-to-add">', '<option value="sanne">Sanne Smit</option>'], false)
        ->assertDontSee('<option value="pieter">', false);
});

it('refuses a bad bus name', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    Bus::factory()->create(['name' => 'team']);

    $this->actingAs($admin)->post('/admin/buses', ['name' => 'Team Bus'])->assertSessionHasErrors('name');
    $this->post('/admin/buses', ['name' => 'team'])->assertSessionHasErrors('name');
});

it('deletes a bus with everything on it once its name is typed', function () {
    $admin = apiUser('admin');
    $admin->forceFill(['is_admin' => true])->save();
    $bus = busWith($admin);
    $bus->update(['name' => 'team']);
    $this->postJson('/api/v1/buses/team/events', ['text' => standardText('TASK', 'claude@admin', 'TK-A1B2C3', body: 'Add GET /health.'), 'client_ref' => 'a'])->assertCreated();

    $this->actingAs($admin, 'web')->delete('/admin/buses/team', ['name' => 'team'])
        ->assertRedirect('/admin/buses')
        ->assertSessionHas('status', 'Deleted bus team and everything on it.');

    expect(Bus::count())->toBe(0)
        ->and(BusEvent::count())->toBe(0)
        ->and(BusItem::count())->toBe(0)
        ->and($admin->buses()->count())->toBe(0);
});

it('keeps the bus when the typed name does not match', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    Bus::factory()->create(['name' => 'team']);

    $this->actingAs($admin)->delete('/admin/buses/team', ['name' => 'tea'])
        ->assertRedirect()
        ->assertSessionHasErrorsIn('delete-team', 'name');

    expect(Bus::where('name', 'team')->exists())->toBeTrue();
});

it('lets only admins delete a bus', function () {
    $person = User::factory()->withTwoFactor()->create();
    Bus::factory()->create(['name' => 'team']);

    $this->actingAs($person)->delete('/admin/buses/team', ['name' => 'team'])->assertForbidden();

    expect(Bus::where('name', 'team')->exists())->toBeTrue();
});
