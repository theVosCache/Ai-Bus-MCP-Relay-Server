{{-- A signed-out page: one centred card (400 px, or wide for 460 px) on a soft green glow. --}}
@props(['title', 'wide' => false])
<x-layouts.relay :title="$title">
    <div class="grid min-h-screen grid-cols-[minmax(0,1fr)] place-items-center bg-[radial-gradient(900px_500px_at_50%_-10%,rgb(34_197_94/.10),transparent_60%)] px-4 py-8 max-tablet:items-start max-tablet:pt-10">
        <div @class(['w-full min-w-0', 'max-w-[460px]' => $wide, 'max-w-[400px]' => ! $wide])>
            <x-ui.brand class="mb-6 justify-center" />
            <x-ui.card class="p-5 max-tablet:p-4">
                <x-ui.flash />
                {{ $slot }}
            </x-ui.card>
            {{ $below ?? '' }}
        </div>
    </div>
</x-layouts.relay>
