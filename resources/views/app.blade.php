@php
    $seo = array_merge([
        'title' => config('app.name', 'HIMATIKA UUI'),
        'description' => 'Portal resmi HIMATIKA UUI — Himpunan Mahasiswa Informatika, Universitas Ubudiyah Indonesia.',
        'image' => asset('images/og-default.jpg'),
        'type' => 'website',
        'url' => url()->current(),
        'noindex' => false,
    ], $page['props']['meta'] ?? []);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4b061e">

        <title inertia>{{ $seo['title'] }}</title>
        <meta name="description" content="{{ $seo['description'] }}">
        <link rel="canonical" href="{{ $seo['url'] }}">

        @if (! empty($seo['noindex']))
            <meta name="robots" content="noindex, nofollow">
        @else
            <meta name="robots" content="index, follow">
        @endif

        {{-- Open Graph (WhatsApp, Facebook, LinkedIn) --}}
        <meta property="og:type" content="{{ $seo['type'] }}">
        <meta property="og:site_name" content="HIMATIKA UUI">
        <meta property="og:locale" content="id_ID">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:url" content="{{ $seo['url'] }}">
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:image:alt" content="{{ $seo['title'] }}">

        {{-- Twitter/X --}}
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seo['title'] }}">
        <meta name="twitter:description" content="{{ $seo['description'] }}">
        <meta name="twitter:image" content="{{ $seo['image'] }}">

        <link rel="icon" type="image/png" sizes="180x180" href="{{ asset('images/favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes(auth()->check() ? auth()->user()->role : 'public', Vite::cspNonce())
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>