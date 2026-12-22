<?php

declare(strict_types=1);

namespace App\Relay;

use App\Models\BusEvent;
use TheVosCache\McpSuite\Abms\MessageFormat;
use TheVosCache\McpSuite\Abms\MessageType;

/**
 * What a person reads of a message on the website: the body, or the one-line summary when there is no body (a CLAIM,
 * a JOINED). The header line, ADDRESSED TO and SIGNED BY are shown as badges and facts instead. Text that does not
 * follow the standard (from a person) is shown as it is.
 */
final class MessageText
{
    public static function body(BusEvent $event): string
    {
        $message = (new MessageFormat)->parse($event->text)->message;

        if ($message === null) {
            return $event->text;
        }

        return trim($message->body) !== '' ? trim($message->body) : ($message->tldr ?? $event->text);
    }

    /**
     * The one-line summary of a message (the part after the type and project on line 1); for a JOINED, LEFT or
     * CHECK IN without a note, what happened.
     */
    public static function summary(BusEvent $event): string
    {
        $message = (new MessageFormat)->parse($event->text)->message;
        if ($message?->tldr !== null) {
            return $message->tldr;
        }

        if ($message !== null) {
            return match ($message->type) {
                MessageType::Joined => 'joined the bus',
                MessageType::Left => 'left the bus',
                MessageType::CheckIn => 'checked in',
                default => $message->type->value,
            };
        }

        $firstLine = strtok($event->text, "\n");

        return $firstLine === false ? $event->text : $firstLine;
    }
}
