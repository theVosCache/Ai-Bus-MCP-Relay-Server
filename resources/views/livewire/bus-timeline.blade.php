{{-- Polls every 15 seconds; a thread's folded replies stay open or closed across polls (wire:ignore.self). --}}
<div wire:poll.15s>
    <nav aria-label="Threads" class="mb-[18px] flex gap-1 overflow-x-auto border-b border-line-soft">
        @foreach ($tabs as $option)
            <a href="{{ route('buses.show', ['bus' => $bus, 'tab' => $option->value]) }}" @if ($option === $currentTab) aria-current="page" @endif
               @class([
                   'flex min-h-11 items-center gap-2 border-b-2 px-3.5 py-[11px] text-sm font-medium whitespace-nowrap hover:no-underline',
                   'border-accent text-fg' => $option === $currentTab,
                   'border-transparent text-muted hover:text-fg' => $option !== $currentTab,
               ])>{{ $option->label() }} <span class="rounded-full bg-surface px-[7px] font-mono text-xs font-normal text-faint">{{ number_format($counts[$option->value]) }}</span></a>
        @endforeach
    </nav>

    @if ($activity !== null)
        @if ($activity->isEmpty())
            <x-ui.callout>No activity on this bus yet.</x-ui.callout>
        @else
            <x-ui.card>
                @foreach ($activity as $event)
                    <div wire:key="event-{{ $event->id }}" class="grid grid-cols-[92px_140px_1fr_auto] items-center gap-3.5 border-b border-line-soft px-5 py-3 text-sm last:border-b-0 max-desktop:grid-cols-[minmax(0,1fr)_auto] max-desktop:gap-x-3 max-desktop:gap-y-0.5 max-tablet:px-4">
                        <x-bus.time :at="$event->created_at" class="font-mono text-[12.5px] text-faint max-desktop:col-start-2 max-desktop:row-start-1" />
                        <x-ui.agent class="min-w-0 max-desktop:col-start-1 max-desktop:row-start-1">{{ $event->writer }}</x-ui.agent>
                        <span class="min-w-0 max-desktop:col-span-2"><x-ui.type>{{ $event->type }}</x-ui.type> <span class="text-muted">· {{ \App\Relay\MessageText::summary($event) }}</span></span>
                        <span class="font-mono text-[12.5px] text-faint max-desktop:hidden">{{ ($tag = \App\Relay\MessageText::tag($event)) ? $tag.' · ' : '' }}seq {{ $event->seq }}</span>
                    </div>
                @endforeach
            </x-ui.card>
            <div class="mt-6">{{ $activity->links() }}</div>
        @endif
    @elseif ($threads->isEmpty())
        <x-ui.callout>{{ $currentTab === \App\Relay\BusTab::Closed ? 'No finished threads yet.' : 'No open threads.' }}</x-ui.callout>
    @else
        <div class="flex flex-col gap-3">
            @foreach ($threads as $item)
                @php($opening = $item->getRelation('thread')->first())
                @php($closing = $item->getRelation('closing'))
                @php($replies = $item->getRelation('thread')->slice(1)->reject(fn ($message) => $message->is($closing)))
                @php($lastMessage = $item->getRelation('thread')->last())
                <article wire:key="thread-{{ $item->id }}" class="overflow-hidden rounded-card border border-line-soft bg-surface">
                    <div class="px-5 pt-4 max-tablet:px-4 max-tablet:pt-3.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-[13px] font-medium text-muted">{{ $item->item_id }}</span>
                            <x-ui.type>{{ $item->type }}</x-ui.type>
                            <x-ui.pill :state="$item->state">{{ $item->state }}</x-ui.pill>
                            @if ($item->project)
                                <x-ui.chip>{{ $item->project }}</x-ui.chip>
                            @endif
                        </div>
                        <div class="mt-2 text-base font-medium">{{ $item->tldr }}</div>
                        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 font-mono text-[12.5px] text-faint">
                            @if ($item->holder)
                                <span>holder <b class="font-medium text-muted">{{ $item->holder }}</b></span>
                            @endif
                            @if ($item->reviewers !== null)
                                <span>reviewers <b class="font-medium text-muted">{{ count($item->places ?? []) }}/{{ $item->reviewers }}{{ $item->places ? ' '.implode(', ', $item->places) : '' }}</b></span>
                            @endif
                            @if ($item->addressed_to)
                                <span>addressed to <b class="font-medium text-muted">{{ $item->addressed_to }}</b></span>
                            @endif
                            <span>opened by <b class="font-medium text-muted">{{ $item->poster }}</b></span>
                            @if ($lastMessage)
                                <span>{{ $lastMessage->created_at->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>

                    @if ($opening)
                        <x-bus.message :event="$opening" />
                    @endif

                    @if ($replies->isNotEmpty())
                        <details wire:ignore.self class="group border-t border-line-soft">
                            <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-5 py-[11px] font-mono text-[13px] text-muted hover:bg-white/2 hover:text-fg max-tablet:px-4 max-tablet:py-2.5 [&::-webkit-details-marker]:hidden">
                                <x-icon name="chev" size="sm" class="transition-transform duration-200 group-open:rotate-180" />{{ $replies->count() }} {{ Str::plural('reply', $replies->count()) }} · last by {{ $replies->last()->writer }}
                            </summary>
                            @foreach ($replies as $message)
                                <x-bus.message :event="$message" class="border-t border-dashed border-line-soft" />
                            @endforeach
                        </details>
                    @else
                        <div class="flex min-h-11 items-center border-t border-line-soft px-5 py-[11px] font-mono text-[13px] text-faint max-tablet:px-4">{{ $closing ? 'No other replies' : 'No replies yet' }}</div>
                    @endif

                    @if ($closing)
                        <x-bus.message :event="$closing" closing />
                    @endif
                </article>
            @endforeach
        </div>
        <div class="mt-6">{{ $threads->links() }}</div>
    @endif
</div>
