<?php

declare(strict_types=1);

namespace App\Relay;

use App\Data\IncomingMessage;
use App\Data\PushedEvent;
use App\Exceptions\RelayException;
use App\Models\Bus;
use App\Models\BusEvent;
use Illuminate\Support\Facades\DB;
use TheVosCache\McpSuite\Abms\BusChecks;
use TheVosCache\McpSuite\Abms\BusKind;
use TheVosCache\McpSuite\Abms\Compliance;
use TheVosCache\McpSuite\Abms\ItemState;
use TheVosCache\McpSuite\Abms\Message;
use TheVosCache\McpSuite\Abms\MessageFormat;
use TheVosCache\McpSuite\Abms\MessageId;
use TheVosCache\McpSuite\Abms\MessageType;
use TheVosCache\McpSuite\Abms\RefKind;
use TheVosCache\McpSuite\Abms\Thread;
use TheVosCache\McpSuite\Abms\Version;

/**
 * The events of the relay's buses, in one order per bus. A push is checked like aibus checks a post (the standard,
 * the thread rules, secrets, the size of a remote bus, self-address, chain depth, the rate limit) and gets the next
 * seq in one transaction with the bus row locked, so the relay is the referee: the first claim holds the task.
 */
final readonly class RelayStore
{
    /** Types aibus posts itself; they do not count for the rate limit. */
    private const array OWN_TYPES = ['JOINED', 'LEFT', 'CHECK IN'];

    public function __construct(
        private MessageFormat $format,
        private BusChecks $checks,
    ) {}

    /**
     * @throws RelayException
     */
    public function push(IncomingMessage $incoming): PushedEvent
    {
        $parsed = $this->format->parse($incoming->text);
        $message = $parsed->message;

        if ($parsed->compliance === Compliance::NotStandard && ! $parsed->version instanceof Version) {
            throw RelayException::notStandard($parsed->problems);
        }

        if ($parsed->compliance === Compliance::Person || $message === null) {
            throw RelayException::notStandard(['Only messages in the aibus standard (starting with 🤖) can be pushed.']);
        }

        $writer = $message->writer();
        if ($writer === null || $writer->user !== $incoming->user->handle) {
            throw new RelayException(ErrorCode::Refused, "This token belongs to {$incoming->user->handle}; it can only post messages written by {$incoming->user->handle}'s agents or by {$incoming->user->handle}.");
        }

        if ($message->version !== Version::V1) {
            throw RelayException::notStandard(["This bus is on ABMS V1; this message is written in ABMS V{$message->version->value}."]);
        }

        if ($parsed->compliance === Compliance::NotStandard) {
            throw RelayException::notStandard($parsed->problems);
        }

        return DB::transaction(function () use ($incoming, $message): PushedEvent {
            $bus = Bus::query()->whereKey($incoming->bus->id)->lockForUpdate()->firstOrFail();

            $earlier = $bus->events()->where('user_id', $incoming->user->id)->where('client_ref', $incoming->clientRef)->first();
            if ($earlier !== null) {
                if ($earlier->text !== $this->format->render($message)) {
                    throw new RelayException(ErrorCode::ClientRefReused, "client_ref '{$incoming->clientRef}' was already used for another message.");
                }

                return new PushedEvent($earlier, false);
            }

            $thread = $message->id !== null ? $this->thread($bus, $message->id) : null;
            if ($thread !== null && $message->isOpening() && $message->type !== MessageType::Fyi) {
                throw new RelayException(ErrorCode::IdTaken, "There is already a message {$message->id} on this bus. Use a new id.");
            }

            $depth = $message->type === MessageType::Task ? $this->referencedDepth($bus, $message) : null;
            $problems = $this->checks->check($message, BusKind::Remote, $thread, $depth);

            if (! in_array($message->type->value, self::OWN_TYPES, true) && $this->postsInLastHour($bus, (string) $message->writer()) >= (int) config('relay.rate_per_hour')) {
                $problems[] = 'You posted '.config('relay.rate_per_hour').' messages on this bus in the last hour; that is the limit. Ask your user before posting more.';
            }

            if ($problems !== []) {
                throw RelayException::notStandard(array_values(array_unique($problems)));
            }

            return new PushedEvent($this->append($bus, $incoming, $message, $thread, BusChecks::chainDepth($depth)), true);
        });
    }

    /**
     * The thread of an item, or null when the bus has no message with that id.
     */
    public function thread(Bus $bus, MessageId $id): ?Thread
    {
        $texts = $bus->events()->where('item_id', $id->value)->orderBy('seq')->pluck('text');
        if ($texts->isEmpty()) {
            return null;
        }

        $opening = $this->format->parse((string) $texts->shift())->message;
        if ($opening === null) {
            return null;
        }

        $thread = Thread::open($opening);
        foreach ($texts as $text) {
            $reply = $this->format->parse((string) $text)->message;
            // Relays up to 0.3.0 stored a second CHECK IN on an answered request; it changes nothing.
            if ($reply !== null && $thread->problemsFor($reply) === []) {
                $thread = $thread->with($reply);
            }
        }

        return $thread;
    }

    private function append(Bus $bus, IncomingMessage $incoming, Message $message, ?Thread $thread, int $depth): BusEvent
    {
        $seq = $bus->last_seq + 1;
        $bus->last_seq = $seq;
        $bus->save();

        $event = $bus->events()->create([
            'seq' => $seq,
            'item_id' => $message->id?->value,
            'type' => $message->type->value,
            'writer' => (string) $message->writer(),
            'addressed_to' => $message->addressedTo !== null ? (string) $message->addressedTo : null,
            'text' => $this->format->render($message),
            'user_id' => $incoming->user->id,
            'client_ref' => $incoming->clientRef,
            'created_at' => now(),
        ]);

        if ($message->id === null) {
            return $event;
        }

        if ($thread === null) {
            $bus->items()->create([
                'item_id' => $message->id->value,
                'type' => $message->type->value,
                'state' => ItemState::Open->value,
                'poster' => (string) $message->writer(),
                'addressed_to' => $message->addressedTo !== null ? (string) $message->addressedTo : null,
                'project' => $message->project,
                'tldr' => (string) $message->tldr,
                'depth' => $depth,
                'last_seq' => $seq,
            ]);

            return $event;
        }

        $next = $thread->with($message);
        $bus->items()->where('item_id', $message->id->value)->update([
            'state' => $next->state->value,
            'holder' => $next->holder !== null ? (string) $next->holder : null,
            'last_seq' => $seq,
            'finished_at' => $next->state->isFinished() ? now() : null,
            'updated_at' => now(),
        ]);

        return $event;
    }

    private function referencedDepth(Bus $bus, Message $message): ?int
    {
        $ids = [];
        foreach ($message->refs as $ref) {
            if ($ref->kind === RefKind::Message && $ref->message?->type() === MessageType::Task) {
                $ids[] = $ref->message->value;
            }
        }
        if ($ids === []) {
            return null;
        }

        $depth = $bus->items()->whereIn('item_id', $ids)->max('depth');

        return $depth === null ? null : (int) $depth;
    }

    private function postsInLastHour(Bus $bus, string $writer): int
    {
        return $bus->events()->where('writer', $writer)->whereNotIn('type', self::OWN_TYPES)->where('created_at', '>=', now()->subHour())->count();
    }
}
