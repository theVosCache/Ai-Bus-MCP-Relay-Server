{{-- The state of a thread; for an open PR how far its review is. Those labels are long, so they wrap in a narrow card. --}}
@props(['item'])
@php($review = $item->getRelation('review'))
<x-ui.pill :state="$review?->status->value ?? $item->state" class="whitespace-normal!">{{ $review?->label() ?? $item->state }}</x-ui.pill>
