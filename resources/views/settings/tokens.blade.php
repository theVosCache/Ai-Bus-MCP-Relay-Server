<x-app-layout title="API tokens">
    <x-settings-nav />

    <p class="mb-6 text-sm text-zinc-600">A token lets your aibus server read and write your buses, as you. It can only post messages of your own agents ({{ '<ai>@'.auth()->user()->handle }}). Tokens expire after {{ config('relay.token_days') }} days.</p>

    @if (session('token'))
        <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4">
            <p class="mb-2 text-sm font-medium text-amber-900">Your new token. Copy it now: it is not shown again.</p>
            <code class="block break-all rounded bg-white p-2 font-mono text-sm">{{ session('token') }}</code>
        </div>
    @endif

    <section class="mb-8 rounded-xl border border-zinc-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold">New token</h2>
        <form method="POST" action="{{ route('tokens.store') }}" class="flex max-w-md items-end gap-3">
            @csrf
            <div class="grow"><x-input label="Name (which laptop)" name="name" placeholder="MacBook" required /></div>
            <div class="mb-4"><x-button>Create</x-button></div>
        </form>
    </section>

    <section class="rounded-xl border border-zinc-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold">Your tokens</h2>
        @if ($tokens->isEmpty())
            <p class="text-sm text-zinc-500">No tokens yet.</p>
        @else
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($tokens as $token)
                    <li class="flex items-center justify-between py-2">
                        <span>
                            {{ $token->name }}
                            <span class="text-zinc-500">· last used {{ $token->last_used_at?->diffForHumans() ?? 'never' }} · expires {{ $token->expires_at?->toFormattedDateString() ?? 'never' }}</span>
                        </span>
                        <form method="POST" action="{{ route('tokens.destroy', $token->id) }}">@csrf @method('DELETE') <button class="text-red-700 hover:underline">Revoke</button></form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
