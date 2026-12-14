{{--
    A Lucide line icon (2 px stroke) in the colour of the text around it. 18 px by default; pass size="sm" for 15 px.
    The icons are the files in resources/views/components/icons; the style guide lists them all.
--}}
@props(['name', 'size' => 'md'])
<svg {{ $attributes->class(['shrink-0 fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]', 'size-[15px]' => $size === 'sm', 'size-[18px]' => $size === 'md', 'size-[22px]' => $size === 'lg']) }} viewBox="0 0 24 24" aria-hidden="true">@include('components.icons.'.$name)</svg>
