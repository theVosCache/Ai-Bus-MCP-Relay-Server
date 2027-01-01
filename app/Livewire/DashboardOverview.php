<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Bus;
use App\Models\BusEvent;
use App\Models\BusItem;
use App\Models\User;
use App\Relay\BusThreads;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

/**
 * The dashboard: the buses a person is a member of and the public ones, with a few numbers and each bus's latest message.
 * Polls every 15 seconds, like the bus page.
 */
final class DashboardOverview extends Component
{
    public function render(BusThreads $threads): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $buses = Bus::query()->openTo($user)->withCount('members')->orderBy('name')->get();
        $busIds = $buses->modelKeys();

        $latest = BusEvent::query()
            ->whereIn('id', BusEvent::query()->selectRaw('max(id)')->whereIn('bus_id', $busIds)->groupBy('bus_id'))
            ->get()
            ->keyBy('bus_id');

        $items = BusItem::query()
            ->whereIn('bus_id', $busIds)
            ->whereIn('item_id', $latest->pluck('item_id')->filter())
            ->get();
        $threads->loadReviews($items, $buses);
        $items = $items->keyBy(fn (BusItem $item): string => $item->bus_id.'/'.$item->item_id);

        $cards = $buses->map(function (Bus $bus) use ($latest, $items): array {
            /** @var BusEvent|null $event */
            $event = $latest->get($bus->id);

            return [
                'bus' => $bus,
                'event' => $event,
                'item' => $event?->item_id !== null ? $items->get($bus->id.'/'.$event->item_id) : null,
            ];
        });

        return view('livewire.dashboard-overview', [
            'cards' => $cards,
            'openThreads' => BusItem::query()->whereIn('bus_id', $busIds)->whereNull('finished_at')->count(),
            'eventsThisWeek' => BusEvent::query()->whereIn('bus_id', $busIds)->where('created_at', '>=', now()->subWeek())->count(),
        ]);
    }
}
