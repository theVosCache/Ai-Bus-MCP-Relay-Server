<?php

declare(strict_types=1);

use Monolog\Processor\PsrLogMessageProcessor;

it('logs a refused message once, whatever is in it', function () {
    $file = tempnam(sys_get_temp_dir(), 'relay-log-');
    config(['logging.default' => 'single', 'logging.channels.single.path' => $file]);
    $bus = busWith(apiUser('matthijs'));
    $text = "🤖 TASK - relay - A message the relay refuses\nADDRESSED TO: ".str_repeat('{exception}', 20)."\n\nBody\n\nSIGNED BY: Claude (claude@matthijs) - TK-A1B2C3";

    try {
        $this->postJson("/api/v1/buses/{$bus->name}/events", ['text' => $text, 'client_ref' => 'log-1'])->assertUnprocessable();
        $log = (string) file_get_contents($file);
    } finally {
        unlink($file);
    }

    expect($log)->toContain('{exception}{exception}')
        ->and(substr_count($log, '#0 '))->toBe(1);
});

it('fills in no placeholders in any log channel', function () {
    foreach (config('logging.channels') as $channel) {
        expect($channel['replace_placeholders'] ?? false)->toBeFalse()
            ->and($channel['processors'] ?? [])->not->toContain(PsrLogMessageProcessor::class);
    }
});
