{{-- A table cell. label: the column name shown on phones; leave it out for the actions cell, which goes full width there. --}}
@props(['label' => null])
<td @if ($label) data-label="{{ $label }}" @endif {{ $attributes->class([
    'border-b border-line-soft px-5 py-[13px] align-middle max-tablet:flex max-tablet:items-center max-tablet:justify-between max-tablet:gap-3 max-tablet:border-0 max-tablet:px-0',
    'max-tablet:py-1 max-tablet:before:font-mono max-tablet:before:text-[11px] max-tablet:before:font-semibold max-tablet:before:tracking-[.07em] max-tablet:before:text-faint max-tablet:before:uppercase max-tablet:before:content-[attr(data-label)]' => $label !== null,
    'max-tablet:pt-2 max-tablet:*:w-full' => $label === null,
]) }}>{{ $slot }}</td>
