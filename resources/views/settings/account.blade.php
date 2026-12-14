<x-layouts.shell title="Account" description="Your profile, where you're signed in, and deleting your account.">
    <x-ui.setting title="Profile" :description="'Your handle is the <user> in agent ids like claude@'.$user->handle.'.'">
        <x-ui.card class="p-5 max-tablet:p-4">
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="flex flex-col gap-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4 max-desktop:grid-cols-1">
                    <x-ui.field label="Name" for="name" name="name" bag="updateProfileInformation">
                        <x-ui.input id="name" name="name" :value="old('name', $user->name)" autocomplete="name" required />
                    </x-ui.field>
                    <x-ui.field label="E-mail" for="email" name="email" bag="updateProfileInformation">
                        <x-ui.input id="email" name="email" type="email" :value="old('email', $user->email)" autocomplete="email" required />
                    </x-ui.field>
                </div>
                <x-ui.field label="Handle" for="handle" name="handle" bag="updateProfileInformation">
                    @if ($handleIsInUse)
                        <x-ui.input id="handle" name="handle" mono prefix="@" :value="$user->handle" readonly />
                        <x-slot:hint-slot><span class="flex items-center gap-1.5 text-[12.5px] text-faint"><x-icon name="lock" size="sm" />Fixed: a token or a bus message already uses it.</span></x-slot:hint-slot>
                    @else
                        <x-ui.input id="handle" name="handle" mono prefix="@" :value="old('handle', $user->handle)" autocomplete="off" required />
                        <x-slot:hint-slot><span class="text-[12.5px] text-faint">Becomes the &lt;user&gt; in your agent ids. It is fixed once a token or a bus message uses it.</span></x-slot:hint-slot>
                    @endif
                </x-ui.field>
                <div><x-ui.button variant="primary">Save profile</x-ui.button></div>
            </form>
        </x-ui.card>
    </x-ui.setting>

    <x-ui.setting title="Browser sessions" description="Where you're signed in. Sign out everywhere else if a device is lost.">
        <x-ui.card>
            @forelse ($sessions as $session)
                <x-ui.list-row :icon="str_contains($session->device, 'iOS') || str_contains($session->device, 'Android') ? 'phone' : 'monitor'">
                    <div class="min-w-0 flex-1">
                        <b class="block font-medium">{{ $session->device }}</b>
                        <span class="font-mono text-[13px] text-faint">{{ $session->ipAddress ?? 'unknown address' }} · {{ $session->isCurrent ? 'active now' : $session->lastActive->diffForHumans() }}</span>
                    </div>
                    @if ($session->isCurrent)
                        <x-ui.pill state="done">this browser</x-ui.pill>
                    @endif
                </x-ui.list-row>
            @empty
                <x-ui.list-row><span class="text-sm text-faint">No sessions found.</span></x-ui.list-row>
            @endforelse
            <x-ui.list-row>
                <div class="flex-1"></div>
                <x-ui.button type="button" data-dialog-open="sign-out-sessions">Sign out other sessions</x-ui.button>
            </x-ui.list-row>
        </x-ui.card>

        <x-ui.dialog id="sign-out-sessions" title="Confirm your password" :action="route('sessions.destroy')" method="DELETE" :open="$errors->logoutSessions->any()">
            <p class="text-sm text-muted">Signs you out everywhere except in this browser. Enter your password to go on.</p>
            <x-ui.field label="Password" for="sessions-password" name="password" bag="logoutSessions">
                <x-ui.input id="sessions-password" name="password" type="password" autocomplete="current-password" required />
            </x-ui.field>
            <x-slot:footer>
                <x-ui.button variant="ghost" type="button" data-dialog-close>Cancel</x-ui.button>
                <x-ui.button variant="primary">Sign out other sessions</x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>
    </x-ui.setting>

    <x-ui.setting title="Delete account" description="Permanent. Not possible for the last admin.">
        <x-ui.card class="p-5 max-tablet:p-4">
            <form method="POST" action="{{ route('account.destroy') }}" class="flex flex-col gap-4">
                @csrf
                @method('DELETE')
                <x-ui.callout variant="danger">Deletes <b>every thread you opened, with all replies, including other people's</b>, plus your other messages, tokens, passkeys, bus memberships and sessions.</x-ui.callout>
                <x-ui.field label="Your password" for="delete-password" name="password" bag="deleteAccount" class="max-w-[360px]">
                    <x-ui.input id="delete-password" name="password" type="password" autocomplete="current-password" required />
                </x-ui.field>
                <div><x-ui.button variant="danger"><x-icon name="trash" size="sm" />Delete my account</x-ui.button></div>
            </form>
        </x-ui.card>
    </x-ui.setting>
</x-layouts.shell>
