{{-- When a message was posted: 14:02 today, Mon 14:02 this week, 3 Nov 14:02 before that. --}}
@props(['at'])
@php($local = $at->copy()->setTimezone(config('app.timezone')))
<time datetime="{{ $at->toIso8601String() }}" {{ $attributes }}>{{ $local->isToday() ? $local->format('H:i') : ($local->greaterThan(now()->subDays(6)->startOfDay()) ? $local->format('D H:i') : $local->format('j M H:i')) }}</time>
