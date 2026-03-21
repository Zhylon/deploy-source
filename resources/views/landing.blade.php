<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('A small web interface to deploy applications.') }}">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" href="{{ \App\Support\Deployer::logo() }}">
    <link rel="manifest" href="{{ route('manifest') }}">
    <script>
        {{-- The admin panel stores the selected color mode under the same name. --}}
        (() => {
            const theme = localStorage.getItem('theme');
            const dark = theme === 'dark' || (theme !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.dataset.bsTheme = dark ? 'dark' : 'light';
        })();
    </script>
    @vite(['resources/css/app.css'])
</head>
<body class="d-flex flex-column min-vh-100">
<main class="container flex-grow-1 d-flex flex-column align-items-center justify-content-center text-center py-5">
    <img src="{{ \App\Support\Deployer::logo() }}" alt="" width="96" height="96" class="mb-4">
    <h1>{{ config('app.name') }}</h1>
    <p class="lead landing-text">
        {{ __('Deploy your applications with one click or automatically after every push, without a shell on the server.') }}
    </p>
    <a class="btn btn-primary btn-lg mt-3" href="{{ filament()->getLoginUrl() }}">{{ __('Sign in') }}</a>
</main>

<x-zhylon-credits class="border-top" />
</body>
</html>
