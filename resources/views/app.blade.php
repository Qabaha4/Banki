<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" @class(['dark' => ($appearance ?? 'dark') == 'dark'])>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no">

    {{-- iPhone and iPad: no zooming in on a field that is tapped. Zooming with two fingers still works there, elsewhere it would not. --}}
    <script nonce="{{ Vite::cspNonce() }}">
        if (/iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
            document.querySelector('meta[name=viewport]').content += ', maximum-scale=1';
        }
    </script>

    {{-- Inline script to apply the correct theme immediately --}}
    <script nonce="{{ Vite::cspNonce() }}">
        (function() {
            const appearance = '{{ $appearance ?? 'dark' }}';

            if (appearance === 'system') {
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                if (!prefersDark) {
                    document.documentElement.classList.remove('dark');
                }
            } else if (appearance === 'light') {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    {{-- Tells the server which days the reader means when filtering by date --}}
    <script nonce="{{ Vite::cspNonce() }}">
        document.cookie = 'timezone=' + encodeURIComponent(Intl.DateTimeFormat().resolvedOptions().timeZone || '') +
            ';path=/;max-age=31536000;SameSite=Lax';
    </script>

    {{-- Inline style to set the HTML background color based on our theme in app.css --}}
    <style>
        html {
            background-color: #ffffff;
        }

        html.dark {
            background-color: #0d1210;
        }
    </style>

    <title data-inertia>{{ config('app.name', 'Laravel') }}</title>

    {{-- Browsers hold on to old icons: raise the number when they change. --}}
    <link rel="manifest" href="/site.webmanifest?v=2">
    <link rel="icon" href="/favicon.ico?v=2" sizes="32x32">
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
    <link rel="icon" href="/favicon-16x16.svg?v=2" type="image/svg+xml" sizes="16x16">
    <link rel="icon" href="/favicon-96x96.png?v=2" type="image/png" sizes="96x96">
    {{-- Only the mark, with nothing behind it: an iPhone puts white there in light mode and black in dark.
         Keep its lines thin: with thicker ones the iPhone chose black in light mode too. --}}
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3" sizes="180x180">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="theme-color" content="#00684f">
    <meta name="application-name" content="{{ config('app.name') }}">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=readex-pro:400,500,600,700" rel="stylesheet" />

    @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
    @inertiaHead
</head>

<body class="font-sans antialiased">
    @inertia
</body>

</html>
