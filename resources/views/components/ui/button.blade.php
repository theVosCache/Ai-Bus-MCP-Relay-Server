{{-- A button, or a link that looks like one (pass href). Variants: default, primary, ghost, danger; size sm; block for full width. At least 44 px tall on phones. --}}
@props(['variant' => 'default', 'size' => 'md', 'block' => false, 'href' => null, 'type' => 'submit'])
@php($classes = [
    'inline-flex items-center justify-center gap-2 rounded-control border font-sans font-medium whitespace-nowrap cursor-pointer transition-[background-color,border-color,color,opacity] duration-150 hover:no-underline disabled:cursor-not-allowed disabled:opacity-45 max-tablet:min-h-11',
    'min-h-10 px-4 text-sm' => $size === 'md',
    'min-h-[34px] px-3 text-[13px]' => $size === 'sm',
    'w-full' => $block,
    'border-line bg-surface text-fg hover:bg-raised' => $variant === 'default',
    'border-accent bg-accent font-semibold text-accent-ink hover:bg-accent-hover' => $variant === 'primary',
    'border-transparent bg-transparent text-muted hover:bg-surface hover:text-fg' => $variant === 'ghost',
    'border-red/45 bg-transparent text-red hover:bg-red/12' => $variant === 'danger',
])
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
