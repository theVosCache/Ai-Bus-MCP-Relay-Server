{{--
    A form field: a visible label above, a green star when required, a hint below in faint text, and the validation
    error for name (in error bag bag) in red.
--}}
@props(['label', 'for', 'required' => false, 'hint' => null, 'name' => null, 'bag' => 'default'])
@php($error = $name !== null ? $errors->getBag($bag)->first($name) : null)
<div {{ $attributes->class('flex flex-col gap-1.5') }}>
    <label for="{{ $for }}" class="text-[13px] font-medium text-fg">{{ $label }}@if ($required)<span class="ml-0.5 text-accent">*</span>@endif</label>
    {{ $slot }}
    @if ($error)
        <span class="text-[12.5px] text-red" role="alert">{{ $error }}</span>
    @endif
    @if ($hint)
        <span class="text-[12.5px] text-faint">{{ $hint }}</span>
    @elseif (isset($hintSlot))
        {{ $hintSlot }}
    @endif
</div>
