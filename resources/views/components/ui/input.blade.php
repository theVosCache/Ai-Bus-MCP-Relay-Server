{{-- A text input. mono for handles, ids and codes; prefix for a fixed start such as @. 16 px text and 44 px tall on phones. --}}
@props(['mono' => false, 'prefix' => null])
@php($classes = [
    'block w-full min-h-[42px] rounded-control border border-line bg-bg px-3 py-[9px] text-fg transition-[border-color,box-shadow] duration-150 placeholder:text-faint focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent/18 read-only:bg-surface-2 read-only:text-muted max-tablet:min-h-11 max-tablet:text-base',
    'font-mono text-sm' => $mono,
    'font-sans text-[15px]' => ! $mono,
    'pl-7' => $prefix !== null,
])
@if ($prefix !== null)
    <div class="relative">
        <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 font-mono text-sm text-faint">{{ $prefix }}</span>
        <input {{ $attributes->class($classes) }}>
    </div>
@else
    <input {{ $attributes->class($classes) }}>
@endif
