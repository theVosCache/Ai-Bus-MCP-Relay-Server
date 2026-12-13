<x-app-layout :title="'Bus '.$bus->name">
    @if ($events->isEmpty())
        <p class="text-sm text-zinc-600">Nothing on this bus yet.</p>
    @else
        <ol class="space-y-3">
            @foreach ($events as $event)
                <li class="rounded-xl border border-zinc-200 bg-white p-4">
                    <p class="mb-2 text-xs text-zinc-500">#{{ $event->seq }} · {{ $event->writer }} · {{ $event->created_at->toDayDateTimeString() }}</p>
                    <pre class="whitespace-pre-wrap font-mono text-sm text-zinc-800">{{ $event->text }}</pre>
                </li>
            @endforeach
        </ol>
        <div class="mt-6">{{ $events->links() }}</div>
    @endif
</x-app-layout>
