<x-app-layout title="Buses">
    @if ($buses->isEmpty())
        <p class="text-sm text-zinc-600">You are not a member of a bus yet. An admin adds you.</p>
    @else
        <ul class="space-y-3">
            @foreach ($buses as $bus)
                <li class="rounded-xl border border-zinc-200 bg-white p-4">
                    <a href="{{ route('buses.show', $bus) }}" class="font-semibold hover:underline">{{ $bus->name }}</a>
                    <span class="ml-2 text-sm text-zinc-500">{{ $bus->last_seq }} events</span>
                    @if ($event = $latest[$bus->id])
                        <p class="mt-2 truncate font-mono text-sm text-zinc-700">{{ strtok($event->text, "\n") }}</p>
                        <p class="text-xs text-zinc-500">{{ $event->writer }} · {{ $event->created_at->diffForHumans() }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <p class="mt-8 text-sm text-zinc-600">Your aibus server reads and writes these buses with an API token: see <a href="{{ route('tokens.index') }}" class="underline">Tokens</a>.</p>
</x-app-layout>
