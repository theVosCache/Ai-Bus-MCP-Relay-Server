<?php

declare(strict_types=1);

namespace App\Relay;

use App\Data\IncomingMessage;
use App\Data\PushedEvent;
use App\Exceptions\RelayException;
use App\Models\Bus;
use App\Models\BusEvent;
use App\Models\BusItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use TheVosCache\McpSuite\Abms\BusChecks;
use TheVosCache\McpSuite\Abms\BusKind;
use TheVosCache\McpSuite\Abms\Compliance;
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

        if ($parsed->compliance === Compliance::NotStandard) {
            throw RelayException::notStandard($parsed->problems);
        }

        return DB::transaction(function () use ($incoming, $message): PushedEvent {
            $bus = Bus::query()->whereKey($incoming->bus->id)->lockForUpdate()->firstOrFail();

            if ($incoming->readsUpTo < $bus->standard->value) {
                throw RelayException::updateNeeded($bus->standard);
            }

            $earlier = $bus->events()->where('user_id', $incoming->user->id)->where('client_ref', $incoming->clientRef)->first();
            if ($earlier !== null) {
                if (! $this->isSame($earlier, $message)) {
                    throw new RelayException(ErrorCode::ClientRefReused, "client_ref '{$incoming->clientRef}' was already used for another message.");
                }

                return new PushedEvent($earlier, false);
            }

            if ($message->version !== $bus->standard) {
                throw RelayException::notStandard(["This bus is on ABMS V{$bus->standard->value}; this message is written in ABMS V{$message->version->value}."]);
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
        if ($bus->standard !== Version::V1) {
            return Thread::fromTexts(array_values($texts->map(strval(...))->all()), $bus->standard)->thread;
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

    /**
     * Brings the open items up to date after their bus moved to another version: the review places of a PR, and a CHECK IN
     * REQUEST that was answered before.
     */
    public function refreshOpenItems(Bus $bus): void
    {
        $bus->items()->whereNull('finished_at')->eachById(function (BusItem $item) use ($bus): void {
            $thread = $this->thread($bus, new MessageId($item->item_id));
            if ($thread !== null) {
                $item->update($this->stateOf($thread));
            }
        });
    }

    /**
     * Whether a repeated push holds the message that is stored. An aibus writes a waiting message again when its bus moves
     * to another version, so the stored one may be in the older version.
     */
    private function isSame(BusEvent $earlier, Message $message): bool
    {
        $stored = $this->format->parse($earlier->text)->version ?? $message->version;

        return $earlier->text === $this->format->render($message)
            || $earlier->text === $this->format->render($message->inVersion($stored));
    }

    /**
     * What an item keeps of its thread, for the lists.
     *
     * @return array{state: string, holder: ?string, reviewers: ?int, places: ?list<string>, finished_at: ?Carbon}
     */
    private function stateOf(Thread $thread): array
    {
        // On version 1 an answered CHECK IN REQUEST stays with the open threads.
        $finished = $thread->bus === Version::V1 ? $thread->state->isFinished() : $thread->isFinished();
        $wanted = $thread->reviewersWanted();

        return [
            'state' => $thread->state->value,
            'holder' => $thread->holder !== null ? (string) $thread->holder : null,
            'reviewers' => $wanted,
            'places' => $wanted !== null ? array_map(strval(...), $thread->reviewers) : null,
            'finished_at' => $finished ? now() : null,
        ];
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
                ...$this->stateOf(Thread::open($message, $bus->standard)),
                'poster' => (string) $message->writer(),
                'addressed_to' => $message->addressedTo !== null ? (string) $message->addressedTo : null,
                'project' => $message->project,
                'tldr' => (string) $message->tldr,
                'depth' => $depth,
                'last_seq' => $seq,
            ]);

            return $event;
        }

        $bus->items()->where('item_id', $message->id->value)->sole()->update([
            ...$this->stateOf($thread->with($message)),
            'last_seq' => $seq,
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
