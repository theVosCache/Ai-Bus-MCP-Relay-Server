{{-- A pulsing green dot for something that refreshes by itself. --}}
<span {{ $attributes->class('inline-flex items-center gap-[7px] font-mono text-xs text-muted') }}><span class="size-2 rounded-full bg-accent animate-live" aria-hidden="true"></span>{{ $slot }}</span>
