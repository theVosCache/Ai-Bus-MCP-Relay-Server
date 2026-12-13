<x-guest-layout title="Forgot your password?">
    <p class="mb-4 text-sm text-zinc-600">We will e-mail you a link to set a new password.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-input label="E-mail" name="email" type="email" :value="old('email')" required autofocus />
        <x-button>Send the link</x-button>
    </form>
</x-guest-layout>
