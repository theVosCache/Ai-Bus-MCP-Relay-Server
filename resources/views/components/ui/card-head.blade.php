{{-- The header of a card: a title (h2), an optional line under it, and optional actions. --}}
@props(['title', 'description' => null])
<div {{ $attributes->class('flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4 max-tablet:flex-wrap max-tablet:px-4 max-tablet:py-3.5') }}>
    <div>
        <h2 class="font-mono text-base font-semibold tracking-[-.01em]">{{ $title }}</h2>
        @if ($description)
            <p class="mt-0.5 text-sm text-muted">{{ $description }}</p>
        @endif
    </div>
    {{ $slot }}
</div>
