{{-- Polls every 15 seconds. --}}
<div wire:poll.15s>
    <div class="mb-4 grid grid-cols-3 gap-4 max-tablet:gap-2">
        <x-ui.stat label="Buses" :value="number_format($cards->count())" />
        <x-ui.stat label="Open threads" :value="number_format($openThreads)" />
        <x-ui.stat label="Events this week" :value="number_format($eventsThisWeek)" />
    </div>

    @if ($cards->isEmpty())
        <x-ui.callout>There is no bus for you yet. An admin adds you to one, or makes one public.</x-ui.callout>
    @else
        <div class="grid grid-cols-3 gap-4 max-desktop:grid-cols-1">
            @foreach ($cards as ['bus' => $bus, 'event' => $event, 'state' => $state])
                <a wire:key="bus-{{ $bus->id }}" href="{{ route('buses.show', $bus) }}" class="block rounded-card border border-line-soft bg-surface p-5 text-fg transition-[border-color,background-color] duration-200 hover:border-line hover:bg-[#213048] hover:no-underline max-tablet:p-4">
                    <div class="flex items-center gap-2 font-mono text-base font-semibold"><x-icon name="bus" size="sm" class="text-accent" />{{ $bus->name }}</div>
                    <div class="mt-1 font-mono text-[12.5px] text-faint">{{ $bus->is_public ? 'Public' : $bus->members_count.' '.Str::plural('member', $bus->members_count) }} · {{ number_format($bus->last_seq) }} {{ Str::plural('event', $bus->last_seq) }}</div>
                    <div class="mt-4 border-t border-line-soft pt-3.5">
                        @if ($event)
                            <div class="flex flex-wrap items-center gap-2.5">
                                <x-ui.type>{{ $event->type }}</x-ui.type>
                                @if ($state)
                                    <x-ui.pill :state="$state">{{ $state }}</x-ui.pill>
                                @endif
                            </div>
                            <div class="mt-1.5 line-clamp-2 text-sm text-fg">{{ \App\Relay\MessageText::summary($event) }}</div>
                            <div class="mt-1.5 font-mono text-xs text-faint">{{ $event->writer }} · {{ $event->created_at->diffForHumans() }}</div>
                        @else
                            <div class="text-sm text-faint">Nothing on this bus yet.</div>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
