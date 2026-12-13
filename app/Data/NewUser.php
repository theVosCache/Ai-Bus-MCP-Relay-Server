<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A person to add to the relay.
 */
final readonly class NewUser
{
    public function __construct(
        public string $name,
        public string $email,
        public string $handle,
        public bool $isAdmin = false,
    ) {}
}
