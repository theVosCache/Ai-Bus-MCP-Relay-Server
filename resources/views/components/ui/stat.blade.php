@props(['label', 'value'])
<x-ui.card {{ $attributes->class('px-5 py-4 max-tablet:p-3') }}>
    <div class="font-mono text-xs tracking-[.07em] text-faint uppercase max-tablet:text-[10.5px]">{{ $label }}</div>
    <div class="mt-1 font-mono text-[26px] font-semibold max-tablet:text-xl">{{ $value }}</div>
</x-ui.card>
