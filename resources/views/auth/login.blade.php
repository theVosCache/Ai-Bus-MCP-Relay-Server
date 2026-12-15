<x-layouts.auth title="Sign in">
    <h1 class="font-mono text-[22px] font-semibold tracking-[-.01em] max-tablet:text-xl">Sign in</h1>
    <p class="mt-1.5 text-sm text-muted">To the relay at <span class="font-mono text-[.9em]">{{ request()->getHost() }}</span></p>
    <form method="POST" action="{{ route('login') }}" class="mt-5 flex flex-col gap-4">
        @csrf
        <x-ui.field label="E-mail" for="email" name="email">
            <x-ui.input id="email" name="email" type="email" :value="old('email')" autocomplete="username webauthn" required autofocus />
        </x-ui.field>
        <div class="flex flex-col gap-1.5">
            <div class="flex items-center justify-between gap-3">
                <label for="password" class="text-[13px] font-medium text-fg">Password</label>
                <a href="{{ route('password.request') }}" class="text-[13px] max-tablet:inline-flex max-tablet:min-h-11 max-tablet:items-center">Forgot password?</a>
            </div>
            <x-ui.input id="password" name="password" type="password" autocomplete="current-password" required />
        </div>
        <label class="flex min-h-10 cursor-pointer items-center gap-2.5 text-sm max-tablet:min-h-11"><input type="checkbox" name="remember" id="remember" class="size-[18px] accent-accent">Keep me signed in</label>
        <x-ui.button variant="primary" block>Sign in</x-ui.button>
    </form>
    <div class="my-[18px] flex items-center gap-3 font-mono text-xs text-faint before:h-px before:flex-1 before:bg-line-soft after:h-px after:flex-1 after:bg-line-soft">or</div>
    <div data-passkey-scope>
        <x-ui.button type="button" block data-passkey-login><x-icon name="finger" />Sign in with a passkey</x-ui.button>
        <p data-passkey-error class="mt-2 hidden text-sm text-red" role="alert"></p>
    </div>

    <x-slot:below>
        @if ($registrationIsOpen ?? false)
            <p class="mt-4 text-center text-[13px] text-faint">No account? <a href="{{ route('register') }}" class="max-tablet:inline-flex max-tablet:min-h-11 max-tablet:items-center">Create one</a></p>
        @else
            <p class="mt-4 text-center text-[13px] text-faint">No account? Ask a relay admin to add you.</p>
        @endif
        @if ($setupIsOpen ?? false)
            <p class="mt-1.5 text-center text-[13px]"><a href="{{ route('setup.show') }}" class="max-tablet:inline-flex max-tablet:min-h-11 max-tablet:items-center">First-run setup is open: create the first admin</a></p>
        @endif
    </x-slot:below>
</x-layouts.auth>
