<x-guest-layout title="Two-factor authentication">
    <form method="POST" action="{{ route('two-factor.login') }}">
        @csrf
        <p class="mb-4 text-sm text-zinc-600">Enter the authentication code from your authenticator app.</p>
        <x-input label="Code" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus />
        <details class="mb-6 text-sm text-zinc-600">
            <summary class="cursor-pointer">Use a recovery code instead</summary>
            <div class="mt-3"><x-input label="Recovery code" name="recovery_code" autocomplete="off" /></div>
        </details>
        <x-button>Sign in</x-button>
    </form>
</x-guest-layout>
