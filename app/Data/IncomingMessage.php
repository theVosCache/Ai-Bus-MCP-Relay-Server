<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Bus;
use App\Models\User;

/**
 * A message an aibus server pushes for a person: the text in the standard and its own id for this push.
 */
final readonly class IncomingMessage
{
    public function __construct(
        public Bus $bus,
        public User $user,
        public string $text,
        public string $clientRef,
    ) {}
}
