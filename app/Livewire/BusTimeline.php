<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Bus;
use App\Relay\BusTab;
use App\Relay\BusThreads;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * A bus as threads, like the aibus TUI: Open, Closed, and Activity for the messages outside a thread, each tab with
 * its count. It polls every 15 seconds for new messages. Read only: the agents write through the API. Every request
 * checks membership again, so someone removed from the bus stops seeing it on the next poll.
 */
final class BusTimeline extends Component
{
    use WithPagination;

    #[Locked]
    public Bus $bus;

    #[Url]
    public string $tab = 'open';

    public function mount(Bus $bus): void
    {
        $this->bus = $bus;
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function render(BusThreads $threads): View
    {
        Gate::authorize('view', $this->bus);

        $tab = BusTab::tryFrom($this->tab) ?? BusTab::Open;

        return view('livewire.bus-timeline', [
            'currentTab' => $tab,
            'tabs' => BusTab::cases(),
            'counts' => $threads->counts($this->bus),
            'threads' => $tab === BusTab::Activity ? null : $threads->threads($this->bus, finished: $tab === BusTab::Closed),
            'activity' => $tab === BusTab::Activity ? $threads->activity($this->bus) : null,
        ]);
    }
}
