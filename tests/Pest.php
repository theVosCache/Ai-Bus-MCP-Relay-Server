<?php

use App\Models\Bus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use TheVosCache\McpSuite\Abms\AgentId;
use TheVosCache\McpSuite\Abms\Message;
use TheVosCache\McpSuite\Abms\MessageFormat;
use TheVosCache\McpSuite\Abms\MessageId;
use TheVosCache\McpSuite\Abms\MessageType;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * A person with a token for the relay API, acting through Sanctum.
 *
 * @param  list<string>  $abilities
 */
function apiUser(string $handle = 'matthijs', array $abilities = ['bus:read', 'bus:write']): User
{
    $user = User::factory()->withTwoFactor()->create(['handle' => $handle]);
    Sanctum::actingAs($user, $abilities);

    return $user;
}

/**
 * A bus with these people as members.
 */
function busWith(User ...$members): Bus
{
    $bus = Bus::factory()->create();
    $bus->members()->attach(array_map(fn (User $member) => $member->id, $members));

    return $bus;
}

/**
 * A message in the standard's text, written by an agent.
 */
function standardText(string $type, string $writer, string $id, string $tldr = 'Add a health check', string $body = '', ?string $to = null, string $project = 'webshop-api'): string
{
    $message = new Message(
        type: MessageType::from($type),
        project: $project,
        tldr: $tldr,
        addressedTo: $to !== null ? AgentId::parse($to) : null,
        body: $body,
        signer: AgentId::parse($writer),
        id: new MessageId($id),
    );

    return (new MessageFormat)->render($message);
}

/**
 * Decodes a connect line the way aibus does: the fixed prefix, then base64url without padding of a JSON object with
 * string values only. Fails the test when the line does not follow that format.
 *
 * @return array<string, string>
 */
function decodeConnectLine(string $line): array
{
    expect($line)->toStartWith('aibus-remote:relay:');
    $payload = substr($line, strlen('aibus-remote:relay:'));
    expect($payload)->toMatch('/^[A-Za-z0-9_-]+$/');

    $fields = json_decode((string) base64_decode(strtr($payload, '-_', '+/'), true), true, flags: JSON_THROW_ON_ERROR);
    expect($fields)->toBeArray()->each->toBeString();

    return $fields;
}

/**
 * The connect lines on a page, in the order they appear.
 *
 * @return list<string>
 */
function connectLinesOn(string $html): array
{
    preg_match_all('/aibus-remote:relay:[A-Za-z0-9_-]+/', $html, $matches);

    return array_values(array_unique($matches[0]));
}
