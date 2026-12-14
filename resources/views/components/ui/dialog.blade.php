{{--
    A dialog (native <dialog>), opened by a button with data-dialog-open="{id}". Centred on desktop, a sheet from the
    bottom on phones. With action, the body and footer are one form. open: show it when the page loads (after a
    validation error, say).
--}}
@props(['id', 'title', 'action' => null, 'method' => 'POST', 'open' => false])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if ($open) data-dialog-open-on-load @endif
    {{ $attributes->class('m-auto w-[calc(100%-32px)] max-w-[460px] rounded-card border border-line-soft bg-surface p-0 text-fg shadow-[0_24px_60px_rgb(0_0_0/.45)] backdrop:bg-[rgb(2_6_23/.7)] max-tablet:mb-0 max-tablet:w-full max-tablet:max-w-none max-tablet:rounded-b-none') }}>
    @if ($action)<form method="POST" action="{{ $action }}">@csrf @if (strtoupper($method) !== 'POST') @method($method) @endif @endif
    <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4 max-tablet:px-4 max-tablet:py-3.5">
        <h2 id="{{ $id }}-title" class="font-mono text-base font-semibold tracking-[-.01em]">{{ $title }}</h2>
        <x-ui.button variant="ghost" size="sm" type="button" data-dialog-close aria-label="Close"><x-icon name="x" size="sm" /></x-ui.button>
    </div>
    <div class="flex flex-col gap-4 p-5 max-tablet:p-4">{{ $slot }}</div>
    @isset($footer)
        <div class="flex justify-end gap-2 border-t border-line-soft px-5 py-3.5 max-tablet:px-4 max-tablet:*:flex-1">{{ $footer }}</div>
    @endisset
    @if ($action)</form>@endif
</dialog>
