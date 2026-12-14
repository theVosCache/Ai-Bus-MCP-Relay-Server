{{-- The relay's dark look (Open Design): slate surfaces, one green accent, Fira Sans 15 px body. --}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-bg">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}aibus relay</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="theme-relay min-h-screen bg-bg font-sans text-[15px]/[1.55] text-fg antialiased">
    {{ $slot }}
    @livewireScripts
</body>
</html>
