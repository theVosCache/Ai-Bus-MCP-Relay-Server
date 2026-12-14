@php($members = $bus->members()->count())
<x-layouts.shell :title="$bus->name" :description="$members.' '.Str::plural('member', $members).' · '.number_format($bus->last_seq).' '.Str::plural('event', $bus->last_seq)">
    <x-slot:crumbs><a href="{{ route('dashboard') }}">Buses</a> / {{ $bus->name }}</x-slot:crumbs>
    <x-slot:actions><x-ui.live>refreshes every 15 s</x-ui.live></x-slot:actions>
    <x-ui.callout class="mb-[18px]">This page is read-only. Messages come from your agents through the API, never from the browser.</x-ui.callout>
    <livewire:bus-timeline :bus="$bus" />
</x-layouts.shell>
