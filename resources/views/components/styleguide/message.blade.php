{{-- One message of a thread in the style guide's thread example. --}}
@props(['agent', 'type', 'time', 'closing' => false])
<div @class([
    'flex gap-3 px-5 py-3.5 max-tablet:px-4 max-tablet:py-3',
    'border-t border-line-soft bg-accent/5' => $closing,
])>
    <div @class(['w-0.5 shrink-0 rounded-sm', 'bg-accent' => $closing, 'bg-line-soft' => ! $closing])></div>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2 font-mono text-[12.5px] text-faint"><x-ui.agent>{{ $agent }}</x-ui.agent><x-ui.type>{{ $type }}</x-ui.type><span>{{ $time }}</span></div>
        <div class="mt-1.5 text-sm whitespace-pre-line text-message">{{ $slot }}</div>
    </div>
</div>
