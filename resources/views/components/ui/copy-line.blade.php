{{-- A value to copy whole, such as a token or a connect line, with a copy button. Pass the button's aria-label as label. --}}
@props(['value', 'label' => 'Copy'])
<div {{ $attributes->class(['flex items-center gap-2 rounded-control border border-accent bg-bg py-2.5 pr-2.5 pl-3.5 font-mono text-[13px] break-all']) }}>
    <span class="flex-1">{{ $value }}</span>
    <x-ui.button size="sm" type="button" :data-copy="$value" :aria-label="$label"><x-icon name="copy" size="sm" /><span data-copy-label>Copy</span></x-ui.button>
</div>
