@props(['id', 'title', 'lead' => null])
<section id="{{ $id }}" {{ $attributes->class('scroll-mt-4 border-t border-line-soft py-9 first-of-type:border-t-0 first-of-type:pt-0') }}>
    <h2 class="font-mono text-lg font-semibold tracking-[-.01em]">{{ $title }}</h2>
    @if ($lead)
        <p class="mt-1.5 max-w-[68ch] text-muted">{{ $lead }}</p>
    @endif
    {{ $slot }}
</section>
