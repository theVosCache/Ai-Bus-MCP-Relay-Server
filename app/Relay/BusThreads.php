<?php

declare(strict_types=1);

namespace App\Relay;

use App\Models\Bus;
use App\Models\BusEvent;
use App\Models\BusItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use TheVosCache\McpSuite\Abms\ItemState;
use TheVosCache\McpSuite\Abms\MessageType;
use TheVosCache\McpSuite\Abms\Review;

/**
 * Reads a bus as threads: each item with its messages (the opening message, then the replies in order), the thread
 * with the latest message first, and the reply that closed it.
 */
final readonly class BusThreads
{
    public function __construct(private RelayStore $store) {}

    /**
     * The threads of a bus, each with its messages as the relation `thread`, the reply that closed it (or null) as
     * the relation `closing` and how far the review of an open PR is (or null) as the relation `review`.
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
            $item->setRelation('review', $this->review($bus, $item, $thread));
        }

        return $items;
    }

    /**
     * Gives items of any of these buses the relation `review`, as threads() does.
     *
     * @param  Collection<int, BusItem>  $items
     * @param  Collection<int, Bus>  $buses
     */
    public function loadReviews(Collection $items, Collection $buses): void
    {
        $openPrs = $items->filter($this->isOpenPr(...));
        $messages = BusEvent::query()
            ->whereIn('bus_id', $openPrs->pluck('bus_id')->unique())
            ->whereIn('item_id', $openPrs->pluck('item_id')->unique())
            ->orderBy('seq')
            ->get(['id', 'bus_id', 'item_id', 'text'])
            ->groupBy(fn (BusEvent $message): string => $message->bus_id.'/'.$message->item_id);

        foreach ($items as $item) {
            $item->setRelation('review', $this->review($buses->findOrFail($item->bus_id), $item, $messages->get($item->bus_id.'/'.$item->item_id, new Collection)));
        }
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

    /**
     * How far the review of an open PR is, from its messages; null for everything else. It is not stored, so it cannot
     * differ from them. Messages that make no thread (a damaged database) give null too, so the page still opens.
     *
     * @param  Collection<int, BusEvent>  $thread
     */
    private function review(Bus $bus, BusItem $item, Collection $thread): ?Review
    {
        if (! $this->isOpenPr($item)) {
            return null;
        }

        try {
            return $this->store->threadOf($bus, array_values($thread->map(fn (BusEvent $message): string => $message->text)->all()))?->review();
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function isOpenPr(BusItem $item): bool
    {
        return $item->type === MessageType::Pr->value && $item->finished_at === null;
    }
}
