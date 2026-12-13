<x-guest-layout title="Set a new password">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input label="E-mail" name="email" type="email" :value="old('email', $request->email)" required />
        <x-input label="New password" name="password" type="password" autocomplete="new-password" required />
        <x-input label="New password again" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-button>Set password</x-button>
    </form>
</x-guest-layout>
