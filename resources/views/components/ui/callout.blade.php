{{-- A short note at the top of a page or section. Variants: note, ok, warn, danger. Important words go in <b>. --}}
@props(['variant' => 'note', 'icon' => null])
@php($icon ??= match ($variant) { 'ok' => 'shield', 'warn', 'danger' => 'alert', default => 'info' })
<div {{ $attributes->class([
    'flex items-start gap-3 rounded-card border px-4 py-3.5 text-sm [&_b]:font-semibold [&_b]:text-fg',
    'border-line-soft bg-surface-2 text-muted' => $variant === 'note',
    'border-accent/30 bg-accent/12 text-ok-text' => $variant === 'ok',
    'border-amber/30 bg-amber/7 text-warn-text' => $variant === 'warn',
    'border-red/30 bg-red/12 text-danger-text' => $variant === 'danger',
]) }}>
    <x-icon :name="$icon" @class([
        'mt-0.5',
        'text-faint' => $variant === 'note',
        'text-accent' => $variant === 'ok',
        'text-amber' => $variant === 'warn',
        'text-red' => $variant === 'danger',
    ]) />
    <span>{{ $slot }}</span>
</div>
