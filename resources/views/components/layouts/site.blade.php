@props(['title', 'description' => null, 'page' => null])

@php
    use App\Support\Site;

    $description ??= __('home.description');
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">

    @if ($page)
        <link rel="canonical" href="{{ Site::route($page) }}">
        <link rel="alternate" hreflang="cs" href="{{ Site::route($page, 'cs') }}">
        <link rel="alternate" hreflang="en" href="{{ Site::route($page, 'en') }}">
        <link rel="alternate" hreflang="x-default" href="{{ Site::route($page, 'cs') }}">
    @endif

    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ asset('og.png') }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_GB' : 'cs_CZ' }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col overflow-x-clip">
    <a href="#obsah" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-marker focus:px-4 focus:py-2 focus:text-ink">{{ __('site.skip') }}</a>

    <x-site.header />

    <main id="obsah" class="flex-1">
        {{ $slot }}
    </main>

    <x-site.footer />
</body>
</html>
