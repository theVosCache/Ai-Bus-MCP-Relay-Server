<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\BusEvent;

/**
 * The result of a push: the stored event, and whether this push stored it (false for a repeated client_ref).
 */
final readonly class PushedEvent
{
    public function __construct(public BusEvent $event, public bool $created) {}
}
