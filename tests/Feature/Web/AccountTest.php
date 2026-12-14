<?php

declare(strict_types=1);

use App\Models\Bus;
use App\Models\BusEvent;
use App\Models\BusItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

function accountOwner(array $attributes = []): User
{
    return User::factory()->withTwoFactor()->create([
        'name' => 'Matthijs',
        'email' => 'matthijs@example.com',
        'handle' => 'matthijs',
        'password' => 'the-right-password',
        ...$attributes,
    ]);
}

/**
 * A row in the sessions table, as the database session driver writes it.
 */
function browserSession(User $user, string $id, string $userAgent, string $ip = '10.0.0.1'): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $user->id,
        'ip_address' => $ip,
        'user_agent' => $userAgent,
        'payload' => '',
        'last_activity' => now()->getTimestamp(),
    ]);
}

/**
 * Pushes a message on a bus as this person, through the API.
 */
function postAs(User $person, Bus $bus, string $text): void
{
    Sanctum::actingAs($person, ['bus:read', 'bus:write']);
    test()->postJson("/api/v1/buses/{$bus->name}/events", ['text' => $text, 'client_ref' => Str::uuid()->toString()])->assertCreated();
}

it('shows the account page with the profile, the browser sessions and the danger zone', function () {
    $user = accountOwner();

    $this->actingAs($user)->get('/settings/account')
        ->assertOk()
        ->assertSee('matthijs@example.com')
        ->assertSee('Browser sessions')
        ->assertSee('Delete account');
});

it('changes the name and e-mail', function () {
    $user = accountOwner();

    $this->actingAs($user)->from('/settings/account')
        ->put('/user/profile-information', ['name' => 'Matthijs de Vos', 'email' => 'new@example.com', 'handle' => 'matthijs'])
        ->assertRedirect('/settings/account')
        ->assertSessionHasNoErrors();

    expect($user->fresh())
        ->name->toBe('Matthijs de Vos')
        ->email->toBe('new@example.com');
});

it('refuses an e-mail or handle someone else has', function (string $field, string $value) {
    accountOwner();
    $pieter = User::factory()->create(['email' => 'pieter@example.com', 'handle' => 'pieter']);

    $this->actingAs($pieter)
        ->put('/user/profile-information', ['name' => 'Pieter', 'email' => 'pieter@example.com', 'handle' => 'pieter', $field => $value])
        ->assertSessionHasErrorsIn('updateProfileInformation', $field);
})->with([
    'e-mail' => ['email', 'matthijs@example.com'],
    'handle' => ['handle', 'matthijs'],
]);

it('changes the handle while nothing uses it yet', function () {
    $user = accountOwner();

    $this->actingAs($user)
        ->put('/user/profile-information', ['name' => 'Matthijs', 'email' => 'matthijs@example.com', 'handle' => 'mdv'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->handle)->toBe('mdv');
});

it('keeps the handle once a token or a message uses it', function () {
    $user = accountOwner();
    $user->createToken('laptop', ['bus:read']);

    $this->actingAs($user)
        ->put('/user/profile-information', ['name' => 'Matthijs', 'email' => 'matthijs@example.com', 'handle' => 'mdv'])
        ->assertSessionHasErrorsIn('updateProfileInformation', 'handle');

    expect($user->fresh()->handle)->toBe('matthijs');
});

it('lists my browser sessions with the browser and system', function () {
    $user = accountOwner();
    browserSession($user, 'session-firefox', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14.5; rv:133.0) Gecko/20100101 Firefox/133.0', '10.0.0.7');
    browserSession(User::factory()->create(), 'session-someone-else', 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0 Safari/537.36', '10.0.0.9');

    $this->actingAs($user)->get('/settings/account')
        ->assertSee('Firefox on macOS')
        ->assertSee('10.0.0.7')
        ->assertDontSee('10.0.0.9');
});

it('signs out my other browser sessions after the password', function () {
    $user = accountOwner();
    browserSession($user, 'session-old-laptop', 'Mozilla/5.0 (Macintosh) Safari/605.1.15');
    $someoneElse = User::factory()->create();
    browserSession($someoneElse, 'session-someone-else', 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0 Safari/537.36');

    $this->actingAs($user)->delete('/settings/sessions', ['password' => 'wrong'])->assertSessionHasErrorsIn('logoutSessions', 'password');
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1);

    $this->delete('/settings/sessions', ['password' => 'the-right-password'])
        ->assertRedirect('/settings/account')
        ->assertSessionHas('status', 'Signed out of your other browser sessions.');

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $someoneElse->id)->count())->toBe(1);
});

it('needs the password to delete the account', function () {
    $user = accountOwner();

    $this->actingAs($user)->delete('/settings/account', ['password' => 'wrong'])->assertSessionHasErrorsIn('deleteAccount', 'password');

    expect(User::whereKey($user->id)->exists())->toBeTrue();
});

it('refuses to delete the last admin', function () {
    $admin = accountOwner(['is_admin' => true]);

    $this->actingAs($admin)->delete('/settings/account', ['password' => 'the-right-password'])->assertSessionHasErrorsIn('deleteAccount', 'password');

    expect(User::whereKey($admin->id)->exists())->toBeTrue();
});

it('lets an admin go while another admin stays', function () {
    $admin = accountOwner(['is_admin' => true]);
    User::factory()->admin()->create();

    $this->actingAs($admin)->delete('/settings/account', ['password' => 'the-right-password'])->assertRedirect('/login');

    expect(User::whereKey($admin->id)->exists())->toBeFalse();
});

it('deletes the account with every thread it opened, replies of others included, and signs out', function () {
    $matthijs = accountOwner();
    $pieter = User::factory()->withTwoFactor()->create(['handle' => 'pieter']);
    $bus = busWith($matthijs, $pieter);
    browserSession($matthijs, 'session-laptop', 'Mozilla/5.0 (Macintosh) Safari/605.1.15');
    $matthijs->createToken('laptop', ['bus:read']);

    postAs($matthijs, $bus, standardText('TASK', 'claude@matthijs', 'TK-MINE01', 'My task', body: 'Do this.'));
    postAs($pieter, $bus, standardText('CLAIM', 'codex@pieter', 'TK-MINE01', 'Mine'));
    postAs($pieter, $bus, standardText('TASK', 'codex@pieter', 'TK-THEIRS', 'Their task', body: 'Do that.'));

    $this->actingAs($matthijs, 'web')->delete('/settings/account', ['password' => 'the-right-password'])
        ->assertRedirect('/login');

    $this->assertGuest('web');
    expect(User::whereKey($matthijs->id)->exists())->toBeFalse()
        ->and(BusItem::pluck('item_id')->all())->toBe(['TK-THEIRS'])
        ->and(BusEvent::pluck('item_id')->all())->toBe(['TK-THEIRS'])
        ->and(DB::table('sessions')->where('user_id', $matthijs->id)->count())->toBe(0)
        ->and(DB::table('personal_access_tokens')->count())->toBe(0);
});
