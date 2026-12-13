<?php

declare(strict_types=1);

namespace App\Actions\Relay;

use App\Data\IncomingMessage;
use App\Data\PushedEvent;
use App\Relay\RelayStore;

/**
 * An aibus server pushes one message to a relay bus.
 */
final readonly class PushEvent
{
    public function __construct(private RelayStore $store) {}

    public function execute(IncomingMessage $incoming): PushedEvent
    {
        return $this->store->push($incoming);
    }
}
