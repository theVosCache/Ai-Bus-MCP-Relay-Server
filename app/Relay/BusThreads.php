<?php

declare(strict_types=1);

namespace App\Relay;

use App\Models\Bus;
use App\Models\BusEvent;
use App\Models\BusItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use TheVosCache\McpSuite\Abms\ItemState;
use TheVosCache\McpSuite\Abms\MessageType;

/**
 * Reads a bus as threads: each item with its messages (the opening message, then the replies in order), the thread
 * with the latest message first, and the reply that closed it.
 */
final class BusThreads
{
    /**
     * The threads of a bus, each with its messages as the relation `thread` and the reply that closed it (or null) as
     * the relation `closing`.
     *
     * @return LengthAwarePaginator<int, BusItem>
     */
    public function threads(Bus $bus, bool $finished, int $perPage = 20): LengthAwarePaginator
    {
        $items = $bus->items()
            ->when($finished, fn ($query) => $query->whereNotNull('finished_at'), fn ($query) => $query->whereNull('finished_at'))
            ->orderByDesc('last_seq')
            ->paginate($perPage)
            ->withQueryString();

        $messages = $bus->events()
            ->whereIn('item_id', $items->getCollection()->pluck('item_id'))
            ->orderBy('seq')
            ->get()
            ->groupBy('item_id');

        foreach ($items->getCollection() as $item) {
            /** @var Collection<int, BusEvent> $thread */
            $thread = $messages->get($item->item_id, new Collection);
            $item->setRelation('thread', $thread);
            $item->setRelation('closing', $this->closingMessage($item, $thread));
        }

        return $items;
    }

    /**
     * How many open and closed threads, and messages outside a thread, a bus has: the counts on its tabs.
     *
     * @return array{open: int, closed: int, activity: int}
     */
    public function counts(Bus $bus): array
    {
        return [
            BusTab::Open->value => $bus->items()->whereNull('finished_at')->count(),
            BusTab::Closed->value => $bus->items()->whereNotNull('finished_at')->count(),
            BusTab::Activity->value => $bus->events()->whereNull('item_id')->count(),
        ];
    }

    /**
     * The messages outside a thread (JOINED, LEFT, CHECK IN), newest first.
     *
     * @return LengthAwarePaginator<int, BusEvent>
     */
    public function activity(Bus $bus, int $perPage = 50): LengthAwarePaginator
    {
        return $bus->events()->whereNull('item_id')->orderByDesc('seq')->paginate($perPage)->withQueryString();
    }

    /**
     * The reply that closed a thread: the last DONE, MERGED, CLOSED or CHECK IN of a finished thread, or the last ANSWER
     * or CHECK IN of an answered one. Null while the thread is still going.
     *
     * @param  Collection<int, BusEvent>  $thread
     */
    public function closingMessage(BusItem $item, Collection $thread): ?BusEvent
    {
        $closingTypes = match (true) {
            $item->finished_at !== null => [MessageType::Done, MessageType::Merged, MessageType::Closed, MessageType::CheckIn],
            $item->state === ItemState::Answered->value => [MessageType::Answer, MessageType::CheckIn],
            default => [],
        };
        $closingTypes = array_map(fn (MessageType $type): string => $type->value, $closingTypes);

        return $thread->slice(1)->last(fn (BusEvent $message): bool => in_array($message->type, $closingTypes, true));
    }
}
