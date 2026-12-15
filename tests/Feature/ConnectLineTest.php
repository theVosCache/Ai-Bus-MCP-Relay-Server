<?php

declare(strict_types=1);

use App\Relay\ConnectLine;

beforeEach(function () {
    config(['app.url' => 'https://relay.example.com/']);
});

it('puts the relay address and a token in a token line, nothing else', function () {
    $line = ConnectLine::forToken('7|abc+/=xyz');

    expect(decodeConnectLine($line))->toBe(['url' => 'https://relay.example.com', 'token' => '7|abc+/=xyz']);
});

it('puts the relay address and a bus name in a bus line, without a token', function () {
    $line = ConnectLine::forBus('team');

    expect(decodeConnectLine($line))->toBe(['url' => 'https://relay.example.com', 'bus' => 'team']);
});

it('writes base64url without padding', function () {
    foreach (['a', 'ab', 'abc', 'team-ü?>'] as $bus) {
        $payload = substr(ConnectLine::forBus($bus), strlen(ConnectLine::PREFIX));

        expect($payload)->not->toContain('=')->not->toContain('+')->not->toContain('/')
            ->and(decodeConnectLine(ConnectLine::forBus($bus))['bus'])->toBe($bus);
    }
});
