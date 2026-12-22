<?php

declare(strict_types=1);

it('takes the message standard from the package, without reading or writing messages itself', function () {
    $root = dirname(__DIR__, 2).'/app';
    expect(is_dir($root.'/Standard'))->toBeFalse();

    $copies = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        // What every reader and writer of the standard has: the signature.
        if (str_contains((string) file_get_contents($file->getPathname()), 'SIGNED BY: ')) {
            $copies[] = $file->getPathname();
        }
    }

    expect($copies)->toBe([]);
});
