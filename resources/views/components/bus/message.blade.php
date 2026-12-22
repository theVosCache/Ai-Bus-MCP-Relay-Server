{{-- One message of a thread: who wrote it, its type and time, and its text behind a rail (green for the closing reply). --}}
@props(['event', 'closing' => false])
<div {{ $attributes->class(['flex gap-3 px-5 py-3.5 max-tablet:px-4 max-tablet:py-3', 'border-t border-line-soft bg-accent/5' => $closing]) }}>
    <div @class(['w-0.5 shrink-0 rounded-sm', 'bg-accent' => $closing, 'bg-line-soft' => ! $closing])></div>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2 font-mono text-[12.5px] text-faint">
            <x-ui.agent>{{ $event->writer }}</x-ui.agent><x-ui.type>{{ $event->type }}</x-ui.type><x-bus.time :at="$event->created_at" />
            @if ($tag = \App\Relay\MessageText::tag($event))
                <span>{{ $tag }}</span>
            @endif
        </div>
        <div class="mt-1.5 text-sm break-words whitespace-pre-line text-message">{{ \App\Relay\MessageText::body($event) }}</div>
    </div>
</div>
