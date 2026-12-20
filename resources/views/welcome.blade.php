@php
    $t   = $site['theme'];
    $seo = $site['seo'];
@endphp
<!DOCTYPE html>
<html lang="bn">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $seo['meta_title'] ?: $site['site_name'] }}</title>
        <meta name="description" content="{{ $seo['meta_description'] }}">
        <meta name="keywords" content="{{ $seo['meta_keywords'] }}">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $site['site_name'] }}">
        <meta property="og:title" content="{{ $seo['og_title'] }}">
        <meta property="og:description" content="{{ $seo['meta_description'] }}">
        @if ($seo['og_image_url'])
            <meta property="og:image" content="{{ $seo['og_image_url'] }}">
        @endif

        @if ($site['favicon_url'])
            <link rel="icon" href="{{ $site['favicon_url'] }}">
        @endif

        @if ($seo['gsc_code'])
            <meta name="google-site-verification" content="{{ $seo['gsc_code'] }}">
        @endif

        <meta name="theme-color" content="{{ $t['primary'] }}">

        <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;700;900&display=swap" rel="stylesheet">

        {{-- Theme colors chosen in Admin > Settings > Theme (applied before first paint) --}}
        <style>
            :root {
                --theme-primary: {{ $t['primary'] }};
                --theme-secondary: {{ $t['secondary'] }};
                --theme-accent: {{ $t['accent'] }};
                --theme-highlight: {{ $t['highlight'] }};
                --theme-footer: {{ $t['footer'] }};
            }
        </style>

        <!-- Styles / Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @if ($seo['ga_id'])
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $seo['ga_id'] }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '{{ $seo['ga_id'] }}');
            </script>
        @endif
    </head>
    <body>
        <div class="bg-[#f2f2f2] " id="app"></div>
        <script>window.__SITE__ = {{ \Illuminate\Support\Js::from($site) }};</script>
    </body>
</html>
