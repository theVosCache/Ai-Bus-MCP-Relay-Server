<button {{ $attributes->merge(['type' => 'submit', 'class' => 'rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
