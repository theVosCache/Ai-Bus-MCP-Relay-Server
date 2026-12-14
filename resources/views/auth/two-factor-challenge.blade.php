<x-layouts.auth title="Two-factor check">
    <h1 class="font-mono text-[22px] font-semibold tracking-[-.01em] max-tablet:text-xl">Two-factor check</h1>
    <form method="POST" action="{{ route('two-factor.login') }}" class="mt-1.5 flex flex-col gap-4">
        @csrf
        <p class="text-sm text-muted">Enter the 6-digit authentication code from your authenticator app.</p>
        <x-ui.field label="Code" for="code" name="code">
            <x-ui.input id="code" name="code" mono inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="text-center text-xl! tracking-[.4em]" autofocus />
        </x-ui.field>
        <details class="group">
            <summary class="flex min-h-10 cursor-pointer list-none items-center justify-center rounded-control text-sm font-medium text-muted hover:bg-surface-2 hover:text-fg max-tablet:min-h-11 [&::-webkit-details-marker]:hidden">
                <span class="group-open:hidden">Use a recovery code instead</span><span class="hidden group-open:inline">Recovery code</span>
            </summary>
            <div class="mt-2 flex flex-col gap-2">
                <p class="text-sm text-muted">Enter one of your recovery codes. Each code works once.</p>
                <x-ui.field label="Recovery code" for="recovery_code" name="recovery_code">
                    <x-ui.input id="recovery_code" name="recovery_code" mono placeholder="xxxxx-xxxxx" autocomplete="off" />
                </x-ui.field>
            </div>
        </details>
        <x-ui.button variant="primary" block>Continue</x-ui.button>
    </form>

    <x-slot:below>
        <p class="mt-4 text-center text-[13px]"><a href="{{ route('login') }}" class="max-tablet:inline-flex max-tablet:min-h-11 max-tablet:items-center">Back to sign in</a></p>
    </x-slot:below>
</x-layouts.auth>
