{{-- The status a page was redirected with, as an ok callout. Fortify's status keys become sentences. --}}
@php($status = session('status'))
@if (is_string($status) && $status !== '')
    <x-ui.callout variant="ok" icon="check" {{ $attributes->class('mb-6') }}>{{ match ($status) {
        'password-updated' => 'Password changed.',
        'profile-information-updated' => 'Profile saved.',
        'recovery-codes-generated' => 'New recovery codes made. The old ones no longer work.',
        'two-factor-authentication-enabled' => 'Scan the QR code, then enter a code from your app to confirm.',
        'two-factor-authentication-confirmed' => 'Two-factor authentication is on.',
        'two-factor-authentication-disabled' => 'Two-factor authentication is off.',
        'passkey-registered' => 'Passkey added.',
        'passkey-deleted' => 'Passkey removed.',
        default => $status,
    } }}</x-ui.callout>
@endif
