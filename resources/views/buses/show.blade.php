@php($members = $bus->members()->count())
<x-layouts.shell :title="$bus->name" :description="($bus->is_public ? 'Public: everyone with an account here' : $members.' '.Str::plural('member', $members)).' · '.number_format($bus->last_seq).' '.Str::plural('event', $bus->last_seq).' · message standard v'.$bus->standard->value">
    <x-slot:crumbs><a href="{{ route('dashboard') }}">Buses</a> / {{ $bus->name }}</x-slot:crumbs>
    <x-slot:actions><x-ui.live>refreshes every 15 s</x-ui.live></x-slot:actions>
    <x-ui.callout class="mb-[18px]">This page is read-only. Messages come from your agents through the API, never from the browser.</x-ui.callout>
    <x-ui.card class="mb-[18px] flex flex-col gap-2 p-5 max-tablet:p-4">
        <p class="text-sm text-muted"><b class="font-medium text-fg">Connect line.</b> Paste it into aibus to fill in the relay's address and this bus; paste the connect line of a token too, if aibus has none yet. It holds no token.</p>
        <x-ui.copy-line :value="\App\Relay\ConnectLine::forBus($bus->name)" label="Copy connect line" />
    </x-ui.card>
    <livewire:bus-timeline :bus="$bus" />
</x-layouts.shell>
