<x-guest-layout title="Sign in">
    @if ($setupIsOpen ?? false)
        <p class="mb-6 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900">
            The relay has no accounts yet. <a href="{{ route('setup.show') }}" class="font-medium underline">Set up the relay</a> to create the first admin.
        </p>
    @endif
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-input label="E-mail" name="email" type="email" :value="old('email')" autocomplete="username webauthn" required autofocus />
        <x-input label="Password" name="password" type="password" autocomplete="current-password" required />
        <label class="mb-6 flex items-center gap-2 text-sm text-zinc-600">
            <input type="checkbox" name="remember" id="remember"> Keep me signed in
        </label>
        <div class="flex items-center justify-between">
            <x-button>Sign in</x-button>
            <a href="{{ route('password.request') }}" class="text-sm text-zinc-600 hover:text-zinc-900">Forgot your password?</a>
        </div>
    </form>

    <div class="mt-6 border-t border-zinc-200 pt-6">
        <button type="button" data-passkey-login class="w-full rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50">
            Sign in with a passkey
        </button>
        <p data-passkey-error class="mt-2 hidden text-sm text-red-600"></p>
    </div>
</x-guest-layout>
