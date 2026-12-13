@props(['title' => null])
<x-layouts.base :title="$title">
    <main class="mx-auto flex min-h-full max-w-md flex-col justify-center px-6 py-12">
        <p class="mb-8 text-center text-sm font-semibold tracking-wide text-zinc-500">🤖 aibus relay</p>
        <div class="rounded-xl border border-zinc-200 bg-white p-8 shadow-sm">
            @if ($title)
                <h1 class="mb-6 text-xl font-semibold">{{ $title }}</h1>
            @endif
            @if (session('status'))
                <p class="mb-4 rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('status') }}</p>
            @endif
            {{ $slot }}
        </div>
    </main>
</x-layouts.base>
