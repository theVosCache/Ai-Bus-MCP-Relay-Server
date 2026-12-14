{{-- A settings block: the explanation on the left, the form or list on the right (one column on tablets and phones). --}}
@props(['title', 'description' => null])
<section {{ $attributes->class('grid grid-cols-[260px_minmax(0,1fr)] gap-8 border-t border-line-soft py-7 first-of-type:border-t-0 first-of-type:pt-0 max-desktop:grid-cols-1 max-desktop:gap-3.5 max-desktop:py-[22px]') }}>
    <div>
        <h2 class="font-mono text-[15px] font-semibold tracking-[-.01em]">{{ $title }}</h2>
        @if ($description)
            <p class="mt-1.5 text-sm text-muted">{{ $description }}</p>
        @endif
    </div>
    <div class="min-w-0">{{ $slot }}</div>
</section>
