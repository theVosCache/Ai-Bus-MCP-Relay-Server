{{-- A message type (TASK, CLAIM, DONE, ...) as a square badge in caps. --}}
<span {{ $attributes->class('rounded-badge bg-raised px-[7px] py-px font-mono text-[11px]/5 font-semibold tracking-[.04em] whitespace-nowrap text-fg') }}>{{ $slot }}</span>
