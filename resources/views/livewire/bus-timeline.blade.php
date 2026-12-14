{{-- Polls every 15 seconds; a thread's folded replies stay open or closed across polls (wire:ignore.self). --}}
<div wire:poll.15s>
    <nav class="mb-6 flex gap-1 border-b border-zinc-200 text-sm">
        @foreach ($tabs as $option)
            <a href="{{ route('buses.show', ['bus' => $bus, 'tab' => $option->value]) }}"
               @class([
                   '-mb-px border-b-2 px-4 py-2',
                   'border-zinc-900 font-semibold text-zinc-900' => $option === $currentTab,
                   'border-transparent text-zinc-500 hover:text-zinc-900' => $option !== $currentTab,
               ])>{{ $option->label() }}</a>
        @endforeach
    </nav>

    @if ($activity !== null)
        @if ($activity->isEmpty())
            <p class="text-sm text-zinc-600">No activity on this bus yet.</p>
        @else
            <ol class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 bg-white">
                @foreach ($activity as $event)
                    <li wire:key="event-{{ $event->id }}" class="flex items-baseline gap-3 px-4 py-2 text-sm">
                        <span class="w-36 shrink-0 text-xs text-zinc-500">{{ $event->created_at->format('Y-m-d H:i') }}</span>
                        <span class="font-mono text-zinc-800">{{ $event->text }}</span>
                        <span class="ml-auto text-xs text-zinc-400">#{{ $event->seq }}</span>
                    </li>
                @endforeach
            </ol>
            <div class="mt-6">{{ $activity->links() }}</div>
        @endif
    @elseif ($threads->isEmpty())
        <p class="text-sm text-zinc-600">{{ $currentTab === \App\Relay\BusTab::Closed ? 'No finished threads yet.' : 'No open threads.' }}</p>
    @else
        <div class="space-y-4">
            @foreach ($threads as $item)
                @php($opening = $item->getRelation('thread')->first())
                @php($closing = $item->getRelation('closing'))
                @php($replies = $item->getRelation('thread')->slice(1)->reject(fn ($message) => $message->is($closing)))
                <article wire:key="thread-{{ $item->id }}" class="rounded-xl border border-zinc-200 bg-white">
                    <header class="flex flex-wrap items-baseline gap-x-3 gap-y-1 border-b border-zinc-100 px-5 py-3">
                        <span class="font-mono text-sm font-semibold">{{ $item->item_id }}</span>
                        <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-xs font-medium text-zinc-700">{{ $item->type }}</span>
                        <span class="font-medium text-zinc-900">{{ $item->tldr }}</span>
                        <span class="ml-auto flex items-baseline gap-2 text-xs">
                            <span @class([
                                'rounded-full px-2 py-0.5 font-medium',
                                'bg-emerald-50 text-emerald-800' => $item->finished_at !== null,
                                'bg-amber-50 text-amber-800' => $item->finished_at === null,
                            ])>{{ $item->state }}</span>
                            @if ($item->holder)
                                <span class="text-zinc-500">held by {{ $item->holder }}</span>
                            @endif
                            @if ($item->project)
                                <span class="text-zinc-400">{{ $item->project }}</span>
                            @endif
                        </span>
                    </header>

                    <div class="px-5 py-4">
                        @if ($opening)
                            @include('buses.message', ['message' => $opening])
                        @endif

                        @if ($replies->isNotEmpty())
                            <details wire:ignore.self class="group mt-4 pl-8">
                                <summary class="inline-flex cursor-pointer list-none items-center gap-2 text-xs font-medium text-zinc-500 hover:text-zinc-900 [&::-webkit-details-marker]:hidden">
                                    <span class="inline-block transition-transform group-open:rotate-90" aria-hidden="true">▶</span>
                                    {{ $replies->count() }} {{ Str::plural('reply', $replies->count()) }} · last by {{ $replies->last()->writer }}
                                </summary>
                                <ol class="mt-3 space-y-4">
                                    @foreach ($replies as $message)
                                        <li>@include('buses.message', ['message' => $message])</li>
                                    @endforeach
                                </ol>
                            </details>
                        @endif

                        @if ($closing)
                            <div class="mt-4 pl-8">@include('buses.message', ['message' => $closing])</div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-6">{{ $threads->links() }}</div>
    @endif
</div>
