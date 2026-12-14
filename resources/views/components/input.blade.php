@props(['label', 'name', 'type' => 'text', 'bag' => 'default'])
<label class="mb-4 block">
    <span class="mb-1 block text-sm font-medium text-zinc-700">{{ $label }}</span>
    <input type="{{ $type }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-500 focus:outline-none']) }}>
    @error($name, $bag)
        <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
    @enderror
</label>
