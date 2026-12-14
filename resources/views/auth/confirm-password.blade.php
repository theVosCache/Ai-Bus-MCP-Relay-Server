<x-layouts.auth title="Confirm your password">
    <h1 class="font-mono text-[22px] font-semibold tracking-[-.01em] max-tablet:text-xl">Confirm your password</h1>
    <p class="mt-1.5 text-sm text-muted">This is a sensitive action. Enter your password, or use a passkey, to go on; we won't ask again for a while.</p>
    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-5 flex flex-col gap-4">
        @csrf
        <x-ui.field label="Password" for="password" name="password">
            <x-ui.input id="password" name="password" type="password" autocomplete="current-password" required autofocus />
        </x-ui.field>
        <x-ui.button variant="primary" block>Confirm</x-ui.button>
    </form>
    <div class="my-[18px] flex items-center gap-3 font-mono text-xs text-faint before:h-px before:flex-1 before:bg-line-soft after:h-px after:flex-1 after:bg-line-soft">or</div>
    <div data-passkey-scope>
        <x-ui.button type="button" block data-passkey-confirm><x-icon name="finger" />Confirm with a passkey</x-ui.button>
        <p data-passkey-error class="mt-2 hidden text-sm text-red" role="alert"></p>
    </div>

    <x-slot:below>
        <p class="mt-4 text-center text-[13px]"><a href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}" class="max-tablet:inline-flex max-tablet:min-h-11 max-tablet:items-center">Cancel</a></p>
    </x-slot:below>
</x-layouts.auth>
