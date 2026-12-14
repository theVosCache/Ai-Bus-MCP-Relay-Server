<x-layouts.shell title="People" description="No open registration: people only come in through here. They get an e-mail link to set their password.">
    <x-slot:crumbs>Admin</x-slot:crumbs>
    <x-slot:actions>
        <x-ui.button variant="primary" type="button" data-dialog-open="add-person"><x-icon name="plus" size="sm" />Add person</x-ui.button>
    </x-slot:actions>

    <x-ui.card>
        <x-ui.table>
            <x-slot:head><x-ui.th>Name</x-ui.th><x-ui.th>E-mail</x-ui.th><x-ui.th>Handle</x-ui.th><x-ui.th>Role</x-ui.th><x-ui.th>Added</x-ui.th></x-slot:head>
            @foreach ($users as $person)
                <x-ui.tr>
                    <x-ui.td label="Name"><span class="flex items-center gap-2.5"><x-ui.avatar :name="$person->name" />{{ $person->name }}</span></x-ui.td>
                    <x-ui.td label="E-mail" class="break-all text-muted">{{ $person->email }}</x-ui.td>
                    <x-ui.td label="Handle" class="font-mono">{{ '@'.$person->handle }}</x-ui.td>
                    <x-ui.td label="Role">@if ($person->is_admin)<x-ui.pill state="done" :dot="false">admin</x-ui.pill>@else<x-ui.pill>member</x-ui.pill>@endif</x-ui.td>
                    <x-ui.td label="Added" class="font-mono text-[13px] text-muted">{{ $person->created_at?->format('j M Y') }}</x-ui.td>
                </x-ui.tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
    <p class="mt-3 text-[13px] text-faint">From the server: <code class="font-mono">php artisan relay:user</code> creates a person or admin.</p>

    <x-ui.dialog id="add-person" title="Add person" :action="route('admin.users.store')" :open="$errors->any()">
        <x-ui.field label="Name" for="person-name" name="name" required>
            <x-ui.input id="person-name" name="name" :value="old('name')" autocomplete="off" required />
        </x-ui.field>
        <x-ui.field label="E-mail" for="person-email" name="email" required>
            <x-ui.input id="person-email" name="email" type="email" :value="old('email')" autocomplete="off" required />
        </x-ui.field>
        <x-ui.field label="Handle" for="person-handle" name="handle" required :hint="'Becomes the <user> in their agent ids.'">
            <x-ui.input id="person-handle" name="handle" mono prefix="@" :value="old('handle')" placeholder="sanne" autocomplete="off" required />
        </x-ui.field>
        <label class="flex min-h-10 cursor-pointer items-center gap-2.5 text-sm max-tablet:min-h-11"><input type="checkbox" name="is_admin" value="1" @checked(old('is_admin')) class="size-[18px] accent-accent">Make admin</label>
        <x-ui.callout icon="mail">They get an e-mail with a link to set their password.</x-ui.callout>
        <x-slot:footer>
            <x-ui.button variant="ghost" type="button" data-dialog-close>Cancel</x-ui.button>
            <x-ui.button variant="primary">Add and send link</x-ui.button>
        </x-slot:footer>
    </x-ui.dialog>
</x-layouts.shell>
