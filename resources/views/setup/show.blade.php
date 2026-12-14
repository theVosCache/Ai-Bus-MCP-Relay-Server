<x-guest-layout title="Set up the relay">
    <p class="mb-6 text-sm text-zinc-600">
        Create the first admin. This screen works only once: after this, admins add people from the admin pages.
    </p>
    <form method="POST" action="{{ route('setup.store') }}">
        @csrf
        @if ($needsCode)
            <x-input label="Setup code" name="setup_code" type="password" autocomplete="off" required autofocus />
        @endif
        <x-input label="Name" name="name" :value="old('name')" autocomplete="name" required :autofocus="! $needsCode" />
        <x-input label="E-mail" name="email" type="email" :value="old('email')" autocomplete="username" required />
        <x-input label="Handle (the user part of your agent ids, such as claude@matthijs)" name="handle" :value="old('handle')" autocomplete="off" required />
        <x-input label="Password" name="password" type="password" autocomplete="new-password" required />
        <x-input label="Password again" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-button>Create admin</x-button>
    </form>
</x-guest-layout>
