@php($links = ['account.show' => 'Account', 'security.show' => 'Security', 'tokens.index' => 'API tokens'])
<nav class="mb-8 flex gap-1 border-b border-zinc-200 text-sm">
    @foreach ($links as $routeName => $label)
        <a href="{{ route($routeName) }}"
           @class([
               '-mb-px border-b-2 px-4 py-2',
               'border-zinc-900 font-semibold text-zinc-900' => request()->routeIs($routeName),
               'border-transparent text-zinc-500 hover:text-zinc-900' => ! request()->routeIs($routeName),
           ])>{{ $label }}</a>
    @endforeach
</nav>
