<x-guest-layout title="Confirm your password">
    <p class="mb-4 text-sm text-zinc-600">This is a secure area. Confirm your password, or use a passkey, to go on.</p>
    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <x-input label="Password" name="password" type="password" autocomplete="current-password" required autofocus />
        <x-button>Confirm</x-button>
    </form>
    <div class="mt-6 border-t border-zinc-200 pt-6">
        <button type="button" data-passkey-confirm class="w-full rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50">
            Confirm with a passkey
        </button>
        <p data-passkey-error class="mt-2 hidden text-sm text-red-600"></p>
    </div>
</x-guest-layout>
