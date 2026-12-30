{{--
    A signed-in page: the sidebar (a top bar with a menu button at 900 px and less) and the content, up to 1080 px wide.
    title is the page title; description the line under it; actions (slot) sit on the right of the title; crumbs
    above it.
--}}
@props(['title', 'description' => null, 'crumbs' => null])
@php($user = auth()->user())
@php($groups = array_filter([
    'Buses' => [['dashboard', 'dashboard|buses.show', 'dash', 'Dashboard', \App\Models\Bus::query()->openTo($user)->count()]],
    'You' => [
        ['account.show', 'account.*', 'user', 'Account', null],
        ['security.show', 'security.*', 'shield', 'Security', null],
        ['tokens.index', 'tokens.*', 'key', 'API tokens', null],
    ],
    'Admin' => $user->is_admin ? [
        ['admin.users.index', 'admin.users.*', 'users', 'People', null],
        ['admin.buses.index', 'admin.buses.*', 'server', 'Buses', null],
    ] : [],
]))
<x-layouts.relay :title="$title">
    <div class="grid min-h-screen grid-cols-[240px_minmax(0,1fr)] max-desktop:grid-cols-1">
        <aside data-menu class="group/side sticky top-0 flex h-screen flex-col gap-5 border-r border-line-soft bg-surface-2 px-3 py-[18px] max-desktop:z-30 max-desktop:h-auto max-desktop:flex-row max-desktop:flex-wrap max-desktop:items-center max-desktop:justify-between max-desktop:gap-0 max-desktop:border-r-0 max-desktop:border-b max-desktop:px-4 max-desktop:py-2">
            <a href="{{ route('dashboard') }}" class="flex items-center rounded-control px-2 py-1 hover:no-underline max-desktop:min-h-11"><x-ui.brand /></a>
            <button type="button" data-menu-toggle aria-expanded="false" aria-controls="main-menu" aria-label="Menu"
                class="hidden size-11 cursor-pointer place-items-center rounded-control border border-line-soft bg-surface text-fg max-desktop:grid">
                <x-icon name="menu" class="group-data-open/side:hidden" /><x-icon name="x" class="hidden group-data-open/side:block" />
            </button>
            <nav id="main-menu" aria-label="Main" class="flex flex-col gap-5 max-desktop:hidden max-desktop:max-h-[calc(100vh-140px)] max-desktop:w-full max-desktop:gap-1 max-desktop:overflow-y-auto max-desktop:pt-2 max-desktop:pb-1 max-desktop:group-data-open/side:flex">
                @foreach ($groups as $label => $items)
                    <div class="flex flex-col gap-0.5">
                        <div class="px-2.5 py-2 font-mono text-[11px]/none font-semibold tracking-[.08em] text-faint uppercase">{{ $label }}</div>
                        @foreach ($items as [$routeName, $pattern, $icon, $text, $count])
                            @php($isOn = request()->routeIs(...explode('|', $pattern)))
                            <a href="{{ route($routeName) }}" @if ($isOn) aria-current="page" @endif @class([
                                'flex min-h-10 items-center gap-2.5 rounded-control px-2.5 py-[9px] font-medium transition-colors duration-150 hover:no-underline max-desktop:min-h-11',
                                'bg-accent/12 text-accent' => $isOn,
                                'text-muted hover:bg-surface hover:text-fg' => ! $isOn,
                            ])><x-icon :name="$icon" />{{ $text }}@if ($count !== null)<span class="ml-auto font-mono text-xs font-medium text-faint">{{ $count }}</span>@endif</a>
                        @endforeach
                    </div>
                @endforeach
            </nav>
            <div class="mt-auto flex items-center gap-2.5 border-t border-line-soft p-2.5 max-desktop:mt-1 max-desktop:hidden max-desktop:w-full max-desktop:group-data-open/side:flex">
                <x-ui.avatar :name="$user->name" />
                <a href="{{ route('account.show') }}" class="min-w-0 text-fg hover:no-underline">
                    <b class="block truncate text-sm font-medium">{{ $user->name }}</b>
                    <span class="block truncate font-mono text-xs text-faint">{{ '@'.$user->handle }}{{ $user->is_admin ? ' · admin' : '' }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                    @csrf
                    <button type="submit" aria-label="Sign out" title="Sign out" class="grid size-10 cursor-pointer place-items-center rounded-control text-faint hover:bg-surface hover:text-fg max-desktop:size-11"><x-icon name="logout" /></button>
                </form>
            </div>
        </aside>

        <main class="min-w-0">
            <div class="mx-auto max-w-[1080px] px-8 pt-8 pb-20 max-desktop:px-4 max-desktop:pt-6 max-desktop:pb-24 max-tablet:px-3.5 max-tablet:pt-5">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4 max-tablet:mb-[18px] max-tablet:[&>a]:w-full max-tablet:[&>button]:w-full">
                    <div>
                        @if ($crumbs)
                            <div class="mb-2 font-mono text-[13px] text-faint max-tablet:mb-0 [&_a]:text-muted max-tablet:[&_a]:inline-flex max-tablet:[&_a]:min-h-11 max-tablet:[&_a]:items-center">{{ $crumbs }}</div>
                        @endif
                        <h1 class="font-mono text-[22px] font-semibold tracking-[-.01em] max-tablet:text-xl">{{ $title }}</h1>
                        @if ($description)
                            <p class="mt-1.5 text-muted">{{ $description }}</p>
                        @endif
                    </div>
                    {{ $actions ?? '' }}
                </div>
                <x-ui.flash />
                {{ $slot }}
            </div>
        </main>
    </div>
</x-layouts.relay>
