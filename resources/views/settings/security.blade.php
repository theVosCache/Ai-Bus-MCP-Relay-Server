<x-app-layout title="Security">
    <x-settings-nav />

    <div class="space-y-8">
        <section class="rounded-xl border border-zinc-200 bg-white p-6">
            <h2 class="mb-1 text-lg font-semibold">Two-factor authentication</h2>
            <p class="mb-4 text-sm text-zinc-600">A code from an authenticator app after your password. Needed (or a passkey) before you can create API tokens.</p>

            @if ($user->two_factor_confirmed_at)
                <p class="mb-4 text-sm font-medium text-emerald-700">On since {{ $user->two_factor_confirmed_at->toFormattedDateString() }}.</p>
                @if (session('status') === 'recovery-codes-generated' || $passwordRecentlyConfirmed)
                    <details class="mb-4 text-sm">
                        <summary class="cursor-pointer text-zinc-700">Recovery codes</summary>
                        <ul class="mt-2 grid grid-cols-2 gap-1 font-mono text-xs">
                            @foreach ($user->recoveryCodes() as $code)
                                <li>{{ $code }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
                <div class="flex gap-3">
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">@csrf <x-button class="bg-zinc-700">New recovery codes</x-button></form>
                    <form method="POST" action="{{ route('two-factor.disable') }}">@csrf @method('DELETE') <x-button class="bg-red-700 hover:bg-red-600">Turn off</x-button></form>
                </div>
            @elseif ($user->two_factor_secret)
                <p class="mb-3 text-sm text-zinc-700">Scan this QR code with your authenticator app, then enter the code it shows.</p>
                <div class="mb-4 inline-block rounded-md bg-white p-2 ring-1 ring-zinc-200">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="max-w-xs">
                    @csrf
                    <x-input label="Code" name="code" inputmode="numeric" autocomplete="one-time-code" />
                    <x-button>Confirm</x-button>
                </form>
            @else
                <form method="POST" action="{{ route('two-factor.enable') }}">@csrf <x-button>Turn on</x-button></form>
            @endif
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-6">
            <h2 class="mb-1 text-lg font-semibold">Passkeys</h2>
            <p class="mb-4 text-sm text-zinc-600">Sign in with Touch ID, Face ID, Windows Hello or a security key instead of your password.</p>

            @if ($passkeys->isEmpty())
                <p class="mb-4 text-sm text-zinc-500">No passkeys yet.</p>
            @else
                <ul class="mb-4 divide-y divide-zinc-100 text-sm">
                    @foreach ($passkeys as $passkey)
                        <li class="flex items-center justify-between py-2">
                            <span>{{ $passkey->name }} <span class="text-zinc-500">· added {{ $passkey->created_at->toFormattedDateString() }}</span></span>
                            <form method="POST" action="{{ route('passkey.destroy', $passkey) }}">@csrf @method('DELETE') <button class="text-red-700 hover:underline">Remove</button></form>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($passwordRecentlyConfirmed)
                <div class="flex max-w-md items-end gap-3">
                    <label class="block grow">
                        <span class="mb-1 block text-sm font-medium text-zinc-700">Name</span>
                        <input data-passkey-name type="text" placeholder="MacBook" class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    </label>
                    <button type="button" data-passkey-register class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700">Add a passkey</button>
                </div>
                <p data-passkey-error class="mt-2 hidden text-sm text-red-600"></p>
            @else
                <a href="{{ route('password.confirm') }}" class="inline-block rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700">Add a passkey</a>
                <p class="mt-2 text-sm text-zinc-500">You confirm your password first.</p>
            @endif
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-6">
            <h2 class="mb-4 text-lg font-semibold">Password</h2>
            <form method="POST" action="{{ route('user-password.update') }}" class="max-w-sm">
                @csrf
                @method('PUT')
                <x-input label="Current password" name="current_password" type="password" bag="updatePassword" autocomplete="current-password" />
                <x-input label="New password" name="password" type="password" bag="updatePassword" autocomplete="new-password" />
                <x-input label="New password again" name="password_confirmation" type="password" autocomplete="new-password" />
                <x-button>Change password</x-button>
            </form>
        </section>
    </div>
</x-app-layout>
