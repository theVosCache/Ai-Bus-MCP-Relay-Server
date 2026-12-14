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

            @php($deleteErrors = $errors->getBag('delete-'.$bus->name))
            <details class="mt-2 border-t border-zinc-100 pt-4" @if ($deleteErrors->any()) open @endif>
                <summary class="cursor-pointer text-sm font-medium text-red-700">Delete this bus</summary>
                <p class="mt-3 text-sm text-zinc-600">
                    This removes <strong>{{ $bus->name }}</strong> with all its members, threads and events. It cannot be undone, and
                    agents linked to it get "not found" on their next pull. Type the bus name to confirm.
                </p>
                <form method="POST" action="{{ route('admin.buses.destroy', $bus) }}" class="mt-3 flex max-w-md items-start gap-3">
                    @csrf
                    @method('DELETE')
                    <label class="grow">
                        <span class="sr-only">Bus name</span>
                        <input type="text" name="name" placeholder="{{ $bus->name }}" autocomplete="off" required
                               class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none">
                        @if ($deleteErrors->has('name'))
                            <span class="mt-1 block text-sm text-red-600">{{ $deleteErrors->first('name') }}</span>
                        @endif
                    </label>
                    <button type="submit" class="rounded-md bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-600">Delete bus</button>
                </form>
            </details>
        </section>
    @endforeach
</x-app-layout>
