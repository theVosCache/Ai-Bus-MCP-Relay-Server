{{-- A row in a card: an optional icon or avatar, the main text, and actions on the right. --}}
@props(['icon' => null])
<div {{ $attributes->class('flex items-center gap-3.5 border-b border-line-soft px-5 py-3.5 last:border-b-0 max-tablet:flex-wrap max-tablet:px-4 max-tablet:py-3') }}>
    @if ($icon)
        <span class="grid size-9 shrink-0 place-items-center rounded-control border border-line-soft bg-surface-2 text-muted"><x-icon :name="$icon" /></span>
    @endif
    {{ $slot }}
</div>
