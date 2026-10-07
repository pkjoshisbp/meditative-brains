<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Mental Fitness Store' }}</title>
    @livewireStyles
</head>
<body>
    {{ $slot }}
    @livewireScripts
    @include('partials.marketing-tracking')
</body>
</html>
