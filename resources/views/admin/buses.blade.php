<x-app-layout title="Manage buses">
    <section class="mb-8 rounded-xl border border-zinc-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold">New bus</h2>
        <form method="POST" action="{{ route('admin.buses.store') }}" class="flex max-w-md items-end gap-3">
            @csrf
            <div class="grow"><x-input label="Name" name="name" :value="old('name')" placeholder="team" required /></div>
            <div class="mb-4"><x-button>Create</x-button></div>
        </form>
    </section>

    @foreach ($buses as $bus)
        <section class="mb-4 rounded-xl border border-zinc-200 bg-white p-6">
            <h2 class="mb-3 font-semibold">{{ $bus->name }}</h2>
            <ul class="mb-4 divide-y divide-zinc-100 text-sm">
                @forelse ($bus->members as $member)
                    <li class="flex items-center justify-between py-2">
                        <span>{{ $member->name }} <span class="text-zinc-500">· {{ $member->handle }}</span></span>
                        <form method="POST" action="{{ route('admin.buses.members.destroy', [$bus, $member]) }}">@csrf @method('DELETE') <button class="text-red-700 hover:underline">Remove</button></form>
                    </li>
                @empty
                    <li class="py-2 text-zinc-500">No members yet.</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('admin.buses.members.store', $bus) }}" class="flex max-w-md items-end gap-3">
                @csrf
                <div class="grow"><x-input label="Add a member by handle" name="handle" required /></div>
                <div class="mb-4"><x-button>Add</x-button></div>
            </form>
        </section>
    @endforeach
</x-app-layout>
