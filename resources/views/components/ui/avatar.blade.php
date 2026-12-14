{{-- A person's initials in a circle. --}}
@props(['name'])
@php($initials = collect(preg_split('/\s+/', trim($name)) ?: [])->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''))
<span {{ $attributes->class('grid size-8 shrink-0 place-items-center rounded-full bg-raised font-mono text-[13px] font-semibold text-fg') }} aria-hidden="true">{{ $initials ?: '?' }}</span>
