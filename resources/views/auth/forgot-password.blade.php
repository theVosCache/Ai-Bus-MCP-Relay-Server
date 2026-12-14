<x-layouts.auth title="Forgot password">
    <h1 class="font-mono text-[22px] font-semibold tracking-[-.01em] max-tablet:text-xl">Forgot password</h1>
    <p class="mt-1.5 text-sm text-muted">We'll e-mail you a link to set a new password. New people set their first password the same way.</p>
    <form method="POST" action="{{ route('password.email') }}" class="mt-5 flex flex-col gap-4">
        @csrf
        <x-ui.field label="E-mail" for="email" name="email">
            <x-ui.input id="email" name="email" type="email" :value="old('email')" autocomplete="email" required autofocus />
        </x-ui.field>
        <x-ui.button variant="primary" block>Send reset link</x-ui.button>
    </form>

    <x-slot:below>
        <p class="mt-4 text-center text-[13px]"><a href="{{ route('login') }}" class="max-tablet:inline-flex max-tablet:min-h-11 max-tablet:items-center">Back to sign in</a></p>
    </x-slot:below>
</x-layouts.auth>
