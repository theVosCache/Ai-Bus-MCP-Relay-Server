<x-app-layout title="People">
    <section class="mb-8 rounded-xl border border-zinc-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold">Add a person</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="grid max-w-2xl grid-cols-3 gap-3">
            @csrf
            <x-input label="Name" name="name" :value="old('name')" required />
            <x-input label="E-mail" name="email" type="email" :value="old('email')" required />
            <x-input label="Handle (claude@handle)" name="handle" :value="old('handle')" required />
            <label class="col-span-3 flex items-center gap-2 text-sm text-zinc-600"><input type="checkbox" name="is_admin" value="1"> Admin</label>
            <div class="col-span-3"><x-button>Add and send a link</x-button></div>
        </form>
    </section>

    <section class="rounded-xl border border-zinc-200 bg-white p-6">
        <ul class="divide-y divide-zinc-100 text-sm">
            @foreach ($users as $user)
                <li class="py-2">{{ $user->name }} <span class="text-zinc-500">· {{ $user->handle }} · {{ $user->email }}{{ $user->is_admin ? ' · admin' : '' }}</span></li>
            @endforeach
        </ul>
    </section>
</x-app-layout>
