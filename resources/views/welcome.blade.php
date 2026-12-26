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

        @if (!empty($seo['bing_code']))
            <meta name="msvalidate.01" content="{{ $seo['bing_code'] }}">
        @endif

        <meta name="theme-color" content="{{ $t['primary'] }}">

        <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">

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

        @if (!empty($seo['gtm_id']))
            <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
            new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
            j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
            'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
            })(window,document,'script','dataLayer','{{ $seo['gtm_id'] }}');</script>
        @endif

        @if ($seo['ga_id'])
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $seo['ga_id'] }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '{{ $seo['ga_id'] }}');
            </script>
        @endif

        @if (!empty($seo['fb_pixel_id']))
            <script>
                !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
                n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
                t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
                document,'script','https://connect.facebook.net/en_US/fbevents.js');
                fbq('init', '{{ $seo['fb_pixel_id'] }}');
                fbq('track', 'PageView');
            </script>
        @endif

        @if (!empty($seo['adsense_id']))
            <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $seo['adsense_id'] }}" crossorigin="anonymous"></script>
        @endif

        @if (!empty($seo['custom_head']))
            {!! $seo['custom_head'] !!}
        @endif
    </head>
    <body>
        @if (!empty($seo['gtm_id']))
            <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $seo['gtm_id'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        @endif
        <div class="bg-white" id="app"></div>
        <script>window.__SITE__ = {{ \Illuminate\Support\Js::from($site) }};</script>
    </body>
</html>
