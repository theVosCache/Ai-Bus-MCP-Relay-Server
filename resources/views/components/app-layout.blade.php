@props(['title' => null])
<x-layouts.base :title="$title">
    <header class="border-b border-zinc-200 bg-white">
        <nav class="mx-auto flex max-w-5xl items-center gap-6 px-6 py-3 text-sm">
            <a href="{{ route('dashboard') }}" class="font-semibold">🤖 aibus relay</a>
            <a href="{{ route('dashboard') }}" class="text-zinc-600 hover:text-zinc-900">Buses</a>
            <a href="{{ route('account.show') }}" class="text-zinc-600 hover:text-zinc-900">Account</a>
            @if (auth()->user()->is_admin && Route::has('admin.users.index'))
                <a href="{{ route('admin.users.index') }}" class="text-zinc-600 hover:text-zinc-900">People</a>
                <a href="{{ route('admin.buses.index') }}" class="text-zinc-600 hover:text-zinc-900">Manage buses</a>
            @endif
            <a href="{{ route('account.show') }}" class="ml-auto text-zinc-500 hover:text-zinc-900">{{ auth()->user()->name }} ({{ auth()->user()->handle }})</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="text-zinc-600 hover:text-zinc-900">Sign out</button>
            </form>
        </nav>
    </header>
    <main class="mx-auto max-w-5xl px-6 py-8">
        @if ($title)
            <h1 class="mb-6 text-2xl font-semibold">{{ $title }}</h1>
        @endif
        @if (session('status'))
            <p class="mb-6 rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>
</x-layouts.base>
