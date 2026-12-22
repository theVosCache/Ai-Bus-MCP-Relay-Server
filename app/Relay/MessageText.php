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

        return trim($message->body) !== '' ? trim($message->body) : self::summary($event);
    }

    /**
     * The version tag of a message, such as ABMS V2; null for version 1, which has none.
     */
    public static function tag(BusEvent $event): ?string
    {
        return (new MessageFormat)->parse($event->text)->version?->tag();
    }

    /**
     * The one-line summary of a message (the part after the type and project on line 1); for a JOINED, LEFT,
     * CHECK IN or CHECK IN REQUEST without a note, what it says.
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
                MessageType::CheckInRequest => 'Are you still watching?',
                default => $message->type->value,
            };
        }

        $firstLine = strtok($event->text, "\n");

        return $firstLine === false ? $event->text : $firstLine;
    }
}
