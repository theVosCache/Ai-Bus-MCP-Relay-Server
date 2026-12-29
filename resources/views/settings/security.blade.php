@php($passkeyCount = $passkeys->count())
<x-layouts.shell title="Security" description="Password, two-factor and passkeys.">
    @if ($user->hasStrongAuthentication())
        <x-ui.callout variant="ok" class="mb-7"><b>Strong authentication is on</b>: {{ collect([$user->two_factor_confirmed_at ? 'two-factor confirmed' : null, $passkeyCount > 0 ? $passkeyCount.' '.Str::plural('passkey', $passkeyCount) : null])->filter()->implode(' and ') }}. You can make API tokens and open the admin pages. Lose both and every API token is revoked.</x-ui.callout>
    @else
        <x-ui.callout variant="warn" class="mb-7"><b>Strong authentication is off.</b> Turn on two-factor or add a passkey to make API tokens{{ $user->is_admin ? ' and open the admin pages' : '' }}.@if (app()->isLocal()) While the relay runs locally it is not required.@endif</x-ui.callout>
    @endif

    <x-ui.setting title="Password" description="Use a long, unique password.">
        <x-ui.card class="p-5 max-tablet:p-4">
            <form method="POST" action="{{ route('user-password.update') }}" class="flex flex-col gap-4">
                @csrf
                @method('PUT')
                <x-ui.field label="Current password" for="current_password" name="current_password" bag="updatePassword">
                    <x-ui.input id="current_password" name="current_password" type="password" autocomplete="current-password" required />
                </x-ui.field>
                <div class="grid grid-cols-2 gap-4 max-desktop:grid-cols-1">
                    <x-ui.field label="New password" for="password" name="password" bag="updatePassword">
                        <x-ui.input id="password" name="password" type="password" autocomplete="new-password" required />
                    </x-ui.field>
                    <x-ui.field label="Repeat new password" for="password_confirmation">
                        <x-ui.input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required />
                    </x-ui.field>
                </div>
                <div><x-ui.button variant="primary">Change password</x-ui.button></div>
            </form>
        </x-ui.card>
    </x-ui.setting>

    <x-ui.setting title="Two-factor" description="A code from an authenticator app after your password.">
        <x-ui.card>
            @if ($user->two_factor_confirmed_at)
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4 max-tablet:flex-wrap max-tablet:px-4 max-tablet:py-3.5">
                    <div class="flex flex-wrap items-center gap-2.5"><x-ui.pill state="done">on</x-ui.pill><span class="text-[13px] text-muted">confirmed {{ $user->two_factor_confirmed_at->format('j M') }}</span></div>
                    <form method="POST" action="{{ route('two-factor.disable') }}">@csrf @method('DELETE') <x-ui.button variant="danger" size="sm">Turn off</x-ui.button></form>
                </div>
                <div class="flex flex-col gap-4 p-5 max-tablet:p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-mono text-sm font-semibold tracking-[-.01em]">Recovery codes</h3>
                            <p class="mt-1 text-[13px] text-muted">Use one if you lose your phone. Each code works once.</p>
                        </div>
                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">@csrf <x-ui.button variant="ghost" size="sm"><x-icon name="refresh" size="sm" />Regenerate</x-ui.button></form>
                    </div>
                    @if (session('status') === 'recovery-codes-generated' || $passwordRecentlyConfirmed)
                        <details class="group" @if (session('status') === 'recovery-codes-generated') open @endif>
                            <summary class="inline-flex min-h-[34px] cursor-pointer list-none items-center rounded-control border border-line bg-surface px-3 text-[13px] font-medium hover:bg-raised max-tablet:min-h-11 [&::-webkit-details-marker]:hidden">
                                <span class="group-open:hidden">Show codes</span><span class="hidden group-open:inline">Hide codes</span>
                            </summary>
                            <div class="mt-3 grid grid-cols-2 gap-2 rounded-control border border-line-soft bg-bg p-3.5 font-mono text-sm max-tablet:grid-cols-1">
                                @foreach ($user->recoveryCodes() as $code)
                                    <span>{{ $code }}</span>
                                @endforeach
                            </div>
                        </details>
                    @else
                        <div><x-ui.button size="sm" :href="route('password.confirm')">Show codes</x-ui.button></div>
                    @endif
                </div>
            @elseif ($user->two_factor_secret)
                <div class="flex flex-wrap items-center gap-2.5 border-b border-line-soft px-5 py-4 max-tablet:px-4 max-tablet:py-3.5"><x-ui.pill state="claimed">waiting for a code</x-ui.pill></div>
                <div class="flex flex-col gap-4 p-5 max-tablet:p-4">
                    <p class="text-sm text-muted">Scan this QR code with your authenticator app, then enter the code it shows.</p>
                    <div class="w-fit rounded-control bg-white p-2.5">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <div class="flex flex-col gap-1.5">
                        <p class="text-[13px] text-muted">Trouble scanning it? Enter this setup key in your app instead. Keep it to yourself, like a password.</p>
                        <x-ui.copy-line :value="$twoFactorSetupKey" label="Copy setup key" class="max-w-[460px]" />
                    </div>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex max-w-[360px] items-end gap-3 max-tablet:max-w-none">
                        @csrf
                        <x-ui.field label="Code" for="two-factor-code" name="code" bag="confirmTwoFactorAuthentication" class="flex-1">
                            <x-ui.input id="two-factor-code" name="code" mono inputmode="numeric" autocomplete="one-time-code" required />
                        </x-ui.field>
                        <x-ui.button variant="primary">Confirm</x-ui.button>
                    </form>
                </div>
            @else
                <div class="flex items-center justify-between gap-3 px-5 py-4 max-tablet:flex-wrap max-tablet:px-4 max-tablet:py-3.5">
                    <div class="flex items-center gap-2.5"><x-ui.pill state="cancelled">off</x-ui.pill></div>
                    <form method="POST" action="{{ route('two-factor.enable') }}">@csrf <x-ui.button variant="primary" size="sm">Turn on</x-ui.button></form>
                </div>
            @endif
        </x-ui.card>
    </x-ui.setting>

    <x-ui.setting title="Passkeys" description="Sign in with Touch ID, Face ID or a security key. Adding one asks for your password again.">
        <x-ui.card>
            @forelse ($passkeys as $passkey)
                <x-ui.list-row :icon="str_contains(strtolower($passkey->name), 'key') ? 'key' : 'finger'">
                    <div class="min-w-0 flex-1">
                        <b class="block font-medium">{{ $passkey->name }}</b>
                        <span class="font-mono text-[13px] text-faint">added {{ $passkey->created_at->format('j M') }}</span>
                    </div>
                    <form method="POST" action="{{ route('passkey.destroy', $passkey) }}" class="max-tablet:ml-auto">@csrf @method('DELETE') <x-ui.button variant="ghost" size="sm" aria-label="Remove passkey {{ $passkey->name }}"><x-icon name="trash" size="sm" />Remove</x-ui.button></form>
                </x-ui.list-row>
            @empty
                <x-ui.list-row><span class="text-sm text-faint">No passkeys yet.</span></x-ui.list-row>
            @endforelse
            <x-ui.list-row>
                <div class="flex-1"></div>
                @if ($passwordRecentlyConfirmed)
                    <x-ui.button type="button" data-dialog-open="add-passkey"><x-icon name="plus" size="sm" />Add a passkey</x-ui.button>
                @else
                    <x-ui.button :href="route('password.confirm')"><x-icon name="plus" size="sm" />Add a passkey</x-ui.button>
                @endif
            </x-ui.list-row>
        </x-ui.card>

        @if ($passwordRecentlyConfirmed)
            <x-ui.dialog id="add-passkey" title="Add a passkey">
                <div data-passkey-scope class="flex flex-col gap-4">
                    <x-ui.field label="Name" for="passkey-name" hint="Which device or key, so you know which one to remove later.">
                        <x-ui.input id="passkey-name" data-passkey-name placeholder="MacBook Pro · Touch ID" autocomplete="off" />
                    </x-ui.field>
                    <p data-passkey-error class="hidden text-sm text-red" role="alert"></p>
                    <x-ui.button variant="primary" type="button" block data-passkey-register><x-icon name="finger" />Add a passkey</x-ui.button>
                </div>
            </x-ui.dialog>
        @endif
    </x-ui.setting>
</x-layouts.shell>
