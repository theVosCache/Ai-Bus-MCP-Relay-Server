<x-layouts.shell title="API tokens" :description="'Your aibus client uses a token to read and post on every bus you are a member of, and on every public bus. Tokens expire after '.config('relay.token_days').' days.'">
    <x-slot:actions>
        <x-ui.button variant="primary" type="button" data-dialog-open="create-token"><x-icon name="plus" size="sm" />Create token</x-ui.button>
    </x-slot:actions>

    @if (session('token'))
        <x-ui.card class="mb-4 flex flex-col gap-3 p-5 max-tablet:p-4">
            <x-ui.callout variant="warn"><b>Copy it now.</b> The token is shown only once.</x-ui.callout>
            <x-ui.copy-line :value="session('token')" label="Copy token" />
            <div class="flex flex-col gap-2">
                <p class="text-sm text-muted"><b class="font-medium text-fg">Connect line.</b> Paste it into aibus (the bus edit screen, or <code class="font-mono">bus:add</code> / <code class="font-mono">bus:remote</code>) to fill in the relay's address and this token. It holds the token: keep it to yourself.</p>
                <x-ui.copy-line :value="\App\Relay\ConnectLine::forToken(session('token'))" label="Copy connect line" />
            </div>
            <p class="text-[13px] text-faint">Or give it to your aibus client by hand: <code class="font-mono">aibus bus:add &lt;bus&gt; --remote=relay</code>, with the relay at <code class="font-mono">{{ \App\Relay\ConnectLine::baseUrl() }}</code>.</p>
        </x-ui.card>
    @endif

    <x-ui.callout variant="warn" class="mb-4">All your tokens are revoked automatically when you turn off two-factor and have no passkey left.</x-ui.callout>

    <x-ui.card>
        @if ($tokens->isEmpty())
            <x-ui.list-row><span class="text-sm text-faint">No tokens yet.</span></x-ui.list-row>
        @else
            <x-ui.table>
                <x-slot:head><x-ui.th>Name</x-ui.th><x-ui.th>Created</x-ui.th><x-ui.th>Last used</x-ui.th><x-ui.th>Expires</x-ui.th><x-ui.th><span class="sr-only">Actions</span></x-ui.th></x-slot:head>
                @foreach ($tokens as $token)
                    <x-ui.tr>
                        <x-ui.td label="Name"><b class="font-medium">{{ $token->name }}</b></x-ui.td>
                        <x-ui.td label="Created" class="font-mono text-[13px] text-muted">{{ $token->created_at?->format('j M Y') }}</x-ui.td>
                        <x-ui.td label="Last used" class="font-mono text-[13px] text-muted">{{ $token->last_used_at?->diffForHumans() ?? 'never' }}</x-ui.td>
                        <x-ui.td label="Expires" @class(['font-mono text-[13px]', 'text-amber' => $token->expires_at?->lessThan(now()->addWeek())])>{{ $token->expires_at?->diffForHumans() ?? 'never' }}</x-ui.td>
                        <x-ui.td class="text-right">
                            <form method="POST" action="{{ route('tokens.destroy', $token->id) }}">@csrf @method('DELETE') <x-ui.button variant="danger" size="sm">Revoke</x-ui.button></form>
                        </x-ui.td>
                    </x-ui.tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    <x-ui.dialog id="create-token" title="Create API token" :action="route('tokens.store')" :open="$errors->has('name')">
        <x-ui.field label="Name" for="token-name" name="name" required hint="Where it is used, so you know which one to revoke.">
            <x-ui.input id="token-name" name="name" :value="old('name')" placeholder="macbook aibus" autocomplete="off" required />
        </x-ui.field>
        <p class="text-[13px] text-muted">Reads and posts on every bus you are a member of, and on every public bus. Expires in {{ config('relay.token_days') }} days.</p>
        <x-slot:footer>
            <x-ui.button variant="ghost" type="button" data-dialog-close>Cancel</x-ui.button>
            <x-ui.button variant="primary">Create token</x-ui.button>
        </x-slot:footer>
    </x-ui.dialog>
</x-layouts.shell>
