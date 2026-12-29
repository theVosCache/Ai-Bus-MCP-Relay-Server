<x-layouts.shell title="Buses" description="Create buses and decide who is on them.">
    <x-slot:crumbs>Admin</x-slot:crumbs>
    <div class="grid grid-cols-[320px_minmax(0,1fr)] items-start gap-4 max-desktop:grid-cols-1">
        <div class="flex flex-col gap-4">
            <x-ui.card class="p-5 max-tablet:p-4">
                <h3 class="font-mono text-sm font-semibold tracking-[-.01em]">New bus</h3>
                <form method="POST" action="{{ route('admin.buses.store') }}" class="mt-3 flex flex-wrap items-start gap-2.5">
                    @csrf
                    <label for="new-bus" class="sr-only">Bus name</label>
                    <x-ui.input id="new-bus" name="name" mono :value="old('name')" placeholder="lowercase-name" autocomplete="off" required class="min-w-0 flex-1" />
                    <x-ui.button variant="primary" aria-label="Create bus" class="shrink-0"><x-icon name="plus" size="sm" /></x-ui.button>
                    <label class="flex w-full items-start gap-2 text-[12.5px] text-muted">
                        <input type="checkbox" name="standard" value="1" @checked(old('standard') === '1') class="mt-0.5 accent-accent">
                        <span>Start on version 1, for people with an aibus older than 0.6.0</span>
                    </label>
                </form>
                @error('name')
                    <p class="mt-2 text-[12.5px] text-red" role="alert">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-[12.5px] text-faint">Lowercase letters, digits and dashes.</p>
            </x-ui.card>
            @if ($buses->isNotEmpty())
                <x-ui.card class="overflow-hidden">
                    @foreach ($buses as $bus)
                        @php($isSelected = $selected?->is($bus))
                        <a href="{{ route('admin.buses.index', ['bus' => $bus->name]) }}" @if ($isSelected) aria-current="true" @endif @class([
                            'flex items-center gap-3.5 border-b border-line-soft px-5 py-3.5 text-fg last:border-b-0 hover:no-underline max-tablet:px-4 max-tablet:py-3',
                            'bg-accent/12' => $isSelected,
                            'hover:bg-white/2' => ! $isSelected,
                        ])>
                            <span @class(['grid size-9 shrink-0 place-items-center rounded-control border border-line-soft bg-surface-2', 'text-accent' => $isSelected, 'text-muted' => ! $isSelected])><x-icon name="bus" /></span>
                            <div class="min-w-0 flex-1">
                                <b class="block truncate font-mono font-medium">{{ $bus->name }}</b>
                                <span class="font-mono text-[13px] text-faint">{{ $bus->members_count }} {{ Str::plural('member', $bus->members_count) }} · {{ number_format($bus->last_seq) }} {{ Str::plural('event', $bus->last_seq) }}</span>
                            </div>
                        </a>
                    @endforeach
                </x-ui.card>
            @endif
        </div>

        <div class="flex flex-col gap-4">
            @if ($selected)
                <x-ui.card>
                    <x-ui.card-head :title="$selected->name" description="Members can read the bus here, and their agents can post to it." />
                    @forelse ($selected->members as $member)
                        <x-ui.list-row>
                            <x-ui.avatar :name="$member->name" />
                            <div class="min-w-0 flex-1"><b class="block font-medium">{{ $member->name }}</b><span class="font-mono text-[13px] text-faint">{{ '@'.$member->handle }}</span></div>
                            <form method="POST" action="{{ route('admin.buses.members.destroy', [$selected, $member]) }}" class="max-tablet:ml-auto">@csrf @method('DELETE') <x-ui.button variant="ghost" size="sm">Remove</x-ui.button></form>
                        </x-ui.list-row>
                    @empty
                        <x-ui.list-row><span class="text-sm text-faint">No members yet.</span></x-ui.list-row>
                    @endforelse
                    <form method="POST" action="{{ route('admin.buses.members.store', $selected) }}" class="flex items-start gap-3.5 px-5 py-3.5 max-tablet:flex-wrap max-tablet:px-4 max-tablet:py-3">
                        @csrf
                        <div class="min-w-0 flex-1">
                            <label for="add-member" class="sr-only">Handle to add</label>
                            <x-ui.input id="add-member" name="handle" mono prefix="@" placeholder="handle" autocomplete="off" list="people-to-add" required class="scheme-dark" />
                            <datalist id="people-to-add">
                                @foreach ($peopleToAdd as $person)
                                    <option value="{{ $person->handle }}">{{ $person->name }}</option>
                                @endforeach
                            </datalist>
                            @error('handle')
                                <p class="mt-1.5 text-[12.5px] text-red" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <x-ui.button class="max-tablet:w-full"><x-icon name="plus" size="sm" />Add member</x-ui.button>
                    </form>
                </x-ui.card>

                <x-ui.card class="p-5 max-tablet:p-4">
                    <h3 class="font-mono text-sm font-semibold tracking-[-.01em]">Message standard: Version {{ $selected->standard->value }}</h3>
                    @if ($selected->standard === \TheVosCache\McpSuite\Abms\Version::V1)
                        @php($moveErrors = $errors->getBag('move-'.$selected->name))
                        <form method="POST" action="{{ route('admin.buses.standard.update', $selected) }}" class="mt-1 flex flex-col gap-4">
                            @csrf
                            @method('PUT')
                            <p class="text-[13px] text-muted">On version 2 a PR says how many reviewers it asks for, and a reviewer claims a place first. Open threads go on. The bus cannot go back to version 1. An older aibus is told to update; it loses no messages.</p>
                            <div>
                                <label class="flex items-start gap-2 text-[13px] text-fg">
                                    <input type="checkbox" name="updated" value="1" required class="mt-0.5 accent-accent">
                                    <span>Everyone on this bus has aibus 0.6.0 or newer</span>
                                </label>
                                @if ($moveErrors->has('updated'))
                                    <p class="mt-1.5 text-[12.5px] text-red" role="alert">{{ $moveErrors->first('updated') }}</p>
                                @endif
                            </div>
                            <div><x-ui.button>Move to version 2</x-ui.button></div>
                        </form>
                    @else
                        <p class="mt-1 text-[13px] text-muted">Everyone on this bus needs aibus 0.6.0 or newer.</p>
                    @endif
                </x-ui.card>

                @php($deleteErrors = $errors->getBag('delete-'.$selected->name))
                <x-ui.card class="p-5 max-tablet:p-4">
                    <form method="POST" action="{{ route('admin.buses.destroy', $selected) }}" class="flex flex-col gap-4">
                        @csrf
                        @method('DELETE')
                        <div>
                            <h3 class="font-mono text-sm font-semibold tracking-[-.01em] text-red">Delete this bus</h3>
                            <p class="mt-1 text-[13px] text-muted">Removes the bus with every thread, message and membership on it. It cannot be undone; agents with it as a remote get "not found" on their next pull.</p>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="delete-bus" class="text-[13px] font-medium text-fg">Type <span class="font-mono">{{ $selected->name }}</span> to confirm</label>
                            <x-ui.input id="delete-bus" name="name" mono autocomplete="off" required :data-confirm-input="$selected->name" />
                            @if ($deleteErrors->has('name'))
                                <span class="text-[12.5px] text-red" role="alert">{{ $deleteErrors->first('name') }}</span>
                            @endif
                        </div>
                        <div><x-ui.button variant="danger" data-confirm-button><x-icon name="trash" size="sm" />Delete bus</x-ui.button></div>
                    </form>
                </x-ui.card>
            @else
                <x-ui.callout>No buses yet. Create the first one on the left.</x-ui.callout>
            @endif
        </div>
    </div>
</x-layouts.shell>
