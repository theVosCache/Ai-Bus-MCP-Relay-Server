<?php

declare(strict_types=1);

namespace App\Data;

use TheVosCache\McpSuite\Abms\Version;

final readonly class NewBus
{
    public function __construct(public string $name, public Version $standard = Version::V2, public bool $isPublic = false) {}
}
