<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use RectorLaravel\Set\LaravelSetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/database',
        __DIR__.'/routes',
    ])
    // withPhpSets() picks the PHP version from composer.json; Rector deprecated the per-version LevelSetList.
    // app/Standard is a copy of ai-bus-mcp's standard code; it stays identical to it.
    ->withSkip([__DIR__.'/app/Standard'])
    ->withPhpSets()
    ->withSets([
        LaravelSetList::LARAVEL_CODE_QUALITY,
        LaravelSetList::LARAVEL_IF_HELPERS,
    ])
    ->withImportNames(removeUnusedImports: true);
