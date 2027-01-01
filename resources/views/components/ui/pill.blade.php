{{-- A thread state, the review status of a PR or a role as a pill. The colour never stands alone: the word is always the slot. --}}
@props(['state' => null, 'dot' => true])
<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-[9px] py-0.5 font-mono text-xs/5 font-medium',
    'border-line text-muted' => in_array($state, [null, 'cancelled', 'closed'], true),
    'border-blue/35 bg-blue/8 text-blue' => $state === 'open',
    'border-amber/35 bg-amber/8 text-amber' => in_array($state, ['claimed', 'in_review'], true),
    'border-accent/35 bg-accent/12 text-accent' => in_array($state, ['done', 'merged', 'approved'], true),
    'border-violet/35 bg-violet/8 text-violet' => in_array($state, ['answered', 'updated'], true),
    'border-red/35 bg-red/12 text-red' => in_array($state, ['failed', 'changes_requested'], true),
]) }}>@if ($dot && $state !== null)<span class="size-[7px] shrink-0 rounded-full bg-current" aria-hidden="true"></span>@endif{{ $slot }}</span>
