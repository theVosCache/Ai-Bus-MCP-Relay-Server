{{-- A table in a card. On phones (640 px and less) each row becomes a card, labelled from the label of each cell (x-ui.td label="..."). --}}
@props(['head' => null])
<div {{ $attributes->class('overflow-x-auto') }}>
    <table class="w-full border-collapse text-sm max-tablet:block">
        @if ($head)
            <thead class="max-tablet:hidden"><tr>{{ $head }}</tr></thead>
        @endif
        <tbody class="max-tablet:block">{{ $slot }}</tbody>
    </table>
</div>
