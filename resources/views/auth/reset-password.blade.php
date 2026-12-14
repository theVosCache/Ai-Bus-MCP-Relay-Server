<x-layouts.auth title="Set a new password">
    <h1 class="font-mono text-[22px] font-semibold tracking-[-.01em] max-tablet:text-xl">Set a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="mt-5 flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.field label="E-mail" for="email" name="email">
            <x-ui.input id="email" name="email" type="email" :value="old('email', $request->email)" autocomplete="username" required />
        </x-ui.field>
        <x-ui.field label="New password" for="password" name="password">
            <x-ui.input id="password" name="password" type="password" autocomplete="new-password" required autofocus />
        </x-ui.field>
        <x-ui.field label="Repeat new password" for="password_confirmation">
            <x-ui.input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required />
        </x-ui.field>
        <x-ui.button variant="primary" block>Set password</x-ui.button>
    </form>

    <x-slot:below>
        <p class="mt-4 text-center text-[13px]"><a href="{{ route('login') }}" class="max-tablet:inline-flex max-tablet:min-h-11 max-tablet:items-center">Back to sign in</a></p>
    </x-slot:below>
</x-layouts.auth>
