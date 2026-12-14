<x-layouts.auth title="Create the first admin" wide>
    <x-ui.pill state="open">first run</x-ui.pill>
    <h1 class="mt-3 font-mono text-[22px] font-semibold tracking-[-.01em] max-tablet:text-xl">Create the first admin</h1>
    <p class="mt-1.5 text-sm text-muted">This relay has no accounts yet. This page closes for good once the first account exists.</p>
    <form method="POST" action="{{ route('setup.store') }}" class="mt-5 flex flex-col gap-4">
        @csrf
        <div class="grid grid-cols-2 gap-4 max-tablet:grid-cols-1">
            <x-ui.field label="Name" for="name" name="name" required>
                <x-ui.input id="name" name="name" :value="old('name')" autocomplete="name" required :autofocus="! $needsCode" />
            </x-ui.field>
            <x-ui.field label="Handle" for="handle" name="handle" required>
                <x-ui.input id="handle" name="handle" mono prefix="@" :value="old('handle')" placeholder="matthijs" autocomplete="off" required />
            </x-ui.field>
        </div>
        <x-ui.field label="E-mail" for="email" name="email" required>
            <x-ui.input id="email" name="email" type="email" :value="old('email')" autocomplete="username" required />
        </x-ui.field>
        <div class="grid grid-cols-2 gap-4 max-tablet:grid-cols-1">
            <x-ui.field label="Password" for="password" name="password" required>
                <x-ui.input id="password" name="password" type="password" autocomplete="new-password" required />
            </x-ui.field>
            <x-ui.field label="Repeat password" for="password_confirmation" required>
                <x-ui.input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required />
            </x-ui.field>
        </div>
        @if ($needsCode)
            <x-ui.field label="Setup code" for="setup_code" name="setup_code" required hint="From the relay's server config (RELAY_SETUP_CODE).">
                <x-ui.input id="setup_code" name="setup_code" type="password" mono autocomplete="off" required autofocus />
            </x-ui.field>
        @endif
        <x-ui.button variant="primary" block>Create admin and sign in</x-ui.button>
    </form>
</x-layouts.auth>
