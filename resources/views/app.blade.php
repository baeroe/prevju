<!doctype html>
@php($theme = \App\Http\Controllers\ThemeController::current())
<html lang="{{ app()->getLocale() }}" @if ($theme) data-theme="{{ $theme }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    @if ($theme)
        <meta name="theme-color" content="{{ $theme === 'dark' ? '#10171f' : '#f4f4f1' }}">
    @else
        <meta name="theme-color" content="#f4f4f1" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#10171f" media="(prefers-color-scheme: dark)">
    @endif
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    <title>prevju</title>
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
