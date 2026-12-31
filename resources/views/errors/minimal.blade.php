{{-- Every error page. Plain on purpose: it has to work when the rest of the app doesn't. --}}
@php
    $code = trim($__env->yieldContent('code'));
    // Read directly: a missing record is noticed before the language is set.
    $locale = request()->hasSession() ? session('locale', app()->getLocale()) : request()->getPreferredLanguage(['en', 'ar']);
    $theme = request()->cookie('appearance') ?? 'dark';
    [$title, $advice] = match ($code) {
        '401', '403' => ['You can\'t open this page', 'It belongs to someone else, or needs rights you don\'t have.'],
        '404' => ['This page isn\'t here', 'It may have been deleted, or the link is wrong.'],
        '419' => ['This page was open for too long', 'Go back, reload it and try again.'],
        '429' => ['Too many tries in a short time', 'Wait a minute, then try again.'],
        '503' => ['Down for maintenance', 'Try again in a few minutes.'],
        default => ['Something went wrong', 'The problem is on our side. Try again in a few minutes.'],
    };
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-theme="{{ $theme }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __($title, locale: $locale) }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link href="https://fonts.bunny.net/css?family=readex-pro:400,500,600" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --background: #ffffff;
            --foreground: #14201b;
            --muted: #5b6963;
            --primary: #00684f;
            --on-primary: #ffffff;
        }

        [data-theme='dark'] {
            color-scheme: dark;
            --background: #0d1210;
            --foreground: #eef3f0;
            --muted: #9dada5;
            --primary: #5fe0ab;
            --on-primary: #00291e;
        }

        @media (prefers-color-scheme: dark) {
            [data-theme='system'] {
                color-scheme: dark;
                --background: #0d1210;
                --foreground: #eef3f0;
                --muted: #9dada5;
                --primary: #5fe0ab;
                --on-primary: #00291e;
            }
        }

        body {
            display: grid;
            place-content: center;
            min-height: 100svh;
            box-sizing: border-box;
            margin: 0;
            padding: 1.25rem;
            background: var(--background);
            color: var(--foreground);
            font: 0.9375rem/1.6 'Readex Pro', ui-sans-serif, system-ui, sans-serif;
        }

        main {
            max-width: 24rem;
        }

        p {
            margin: 0;
            color: var(--muted);
        }

        h1 {
            margin: 0.25rem 0 0.375rem;
            font-size: 1.375rem;
            font-weight: 600;
            line-height: 1.35;
        }

        a {
            display: inline-flex;
            align-items: center;
            min-height: 3rem;
            margin-top: 1.25rem;
            padding-inline: 1.5rem;
            border-radius: 999px;
            background: var(--primary);
            color: var(--on-primary);
            font-size: 0.9375rem;
            font-weight: 500;
            text-decoration: none;
        }

        a:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }
    </style>
</head>

<body>
    <main>
        <p>{{ __('Error :code', ['code' => $code], $locale) }}</p>
        <h1>{{ __($title, locale: $locale) }}</h1>
        <p>{{ __($advice, locale: $locale) }}</p>
        {{-- When a visit inside the app fails, this page is shown in a frame. --}}
        <a href="{{ url('/dashboard') }}" target="_top">{{ __('Go to my accounts', locale: $locale) }}</a>
    </main>
</body>

</html>
