{{-- A thread state (or a role) as a pill. The colour never stands alone: the word is always the slot. --}}
@props(['state' => null, 'dot' => true])
<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-[9px] py-0.5 font-mono text-xs/5 font-medium',
    'border-line text-muted' => in_array($state, [null, 'cancelled', 'closed'], true),
    'border-blue/35 bg-blue/8 text-blue' => $state === 'open',
    'border-amber/35 bg-amber/8 text-amber' => $state === 'claimed',
    'border-accent/35 bg-accent/12 text-accent' => in_array($state, ['done', 'merged', 'approved'], true),
    'border-violet/35 bg-violet/8 text-violet' => $state === 'answered',
    'border-red/35 bg-red/12 text-red' => $state === 'failed',
]) }}>@if ($dot && $state !== null)<span class="size-[7px] rounded-full bg-current" aria-hidden="true"></span>@endif{{ $slot }}</span>
