<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Abms\MessageFormat;

it('takes the message standard from the package, without a copy of its own', function () {
    $names = array_map(fn (string $path): string => basename($path), glob(dirname((string) (new ReflectionClass(MessageFormat::class))->getFileName()).'/{,V1/,V2/}*.php', GLOB_BRACE) ?: []);
    expect($names)->toContain('MessageFormat.php', 'Thread.php', 'BusChecks.php');

    $copies = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/app', FilesystemIterator::SKIP_DOTS)) as $file) {
        if (in_array($file->getFilename(), $names, true)) {
            $copies[] = $file->getPathname();
        }
    }

    expect($copies)->toBe([]);
});
