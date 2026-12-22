<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Two requests only meet each other in two processes, so this test runs the relay twice on PHP's own web server, both on
 * one SQLite file in a temporary folder.
 */
beforeEach(function () {
    $this->folder = sys_get_temp_dir().'/relay-'.bin2hex(random_bytes(6));
    File::makeDirectory($this->folder);
    touch($this->folder.'/relay.sqlite');

    $this->connection = config('database.default');
    config([
        'database.connections.shared_file' => [...config('database.connections.sqlite'), 'database' => $this->folder.'/relay.sqlite'],
        'database.default' => 'shared_file',
    ]);
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();

    $settings = [
        'APP_DEBUG' => 'true',
        'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'CACHE_STORE' => 'database',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => $this->folder.'/relay.sqlite',
        'DB_URL' => '',
        'LOG_CHANNEL' => 'stderr',
        'PHP_CLI_SERVER_WORKERS' => false,
        'RELAY_API_PER_MINUTE' => '1000',
        'RELAY_RATE_PER_HOUR' => '1000',
    ];

    $this->servers = [];
    $this->urls = [];
    foreach (range(0, 1) as $index) {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        $this->servers[$index] = new Process(
            [(new PhpExecutableFinder)->find(false), '-S', $address, base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
            public_path(),
            $settings,
        );
        // Nobody reads the output, and a full pipe would stop the server.
        $this->servers[$index]->disableOutput()->start();
        $this->urls[$index] = "http://{$address}";
    }

    foreach ($this->urls as $url) {
        retry(50, fn () => Http::timeout(5)->get("{$url}/up")->throw(), 100);
    }
});

afterEach(function () {
    foreach ($this->servers ?? [] as $server) {
        $server->stop();
    }
    DB::purge('shared_file');
    config(['database.default' => $this->connection]);
    File::deleteDirectory($this->folder);
});

it('gives a task to one of two claims that arrive at the same moment, and refuses the other', function () {
    $people = collect(['matthijs', 'pieter'])->map(fn (string $handle) => User::factory()->withTwoFactor()->create(['handle' => $handle]));
    $tokens = $people->map(fn (User $user) => $user->createToken('test', ['bus:read', 'bus:write'])->plainTextToken);
    $path = '/api/v1/buses/'.busWith(...$people)->name.'/events';

    $answers = [];
    foreach (range(1, 15) as $round) {
        $id = sprintf('TK-A1B2%02d', $round);
        Http::withToken($tokens[0])->acceptJson()->post($this->urls[0].$path, ['text' => standardText('TASK', 'claude@matthijs', $id, body: 'Do it.'), 'client_ref' => "task-{$round}"])->throw();

        $claims = Http::pool(fn (Pool $pool) => $people->map(
            fn (User $user, int $index) => $pool->withToken($tokens[$index])->acceptJson()->post($this->urls[$index].$path, ['text' => standardText('CLAIM', "claude@{$user->handle}", $id, 'Mine'), 'client_ref' => "claim-{$round}"]),
        )->all());

        $answers[$round] = collect($claims)->map(fn (Response $claim) => $claim->serverError() ? $claim->json('message') : $claim->status())->sort()->values()->all();
    }

    expect($answers)->each->toBe([201, 422]);
});
