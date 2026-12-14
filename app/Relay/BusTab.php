<?php

declare(strict_types=1);

namespace App\Relay;

/**
 * The tabs of a bus page, like the aibus TUI: the open threads, the finished ones, and the messages outside a thread
 * (JOINED, LEFT, CHECK IN).
 */
enum BusTab: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Activity = 'activity';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open threads',
            self::Closed => 'Closed',
            self::Activity => 'Activity',
        };
    }
}
