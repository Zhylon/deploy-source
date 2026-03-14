@props(['title'])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="PHP Source Deployer">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
    <link rel="manifest" href="{{ route('manifest') }}">
    <script nonce="{{ Vite::cspNonce() }}">
        (() => {
            const theme = localStorage.getItem('theme') ?? 'auto';
            const dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.dataset.bsTheme = theme === 'auto' ? (dark ? 'dark' : 'light') : theme;
        })();
    </script>
    @vite(['resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-md bg-body-tertiary border-bottom">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('index') }}">
            <img src="{{ \App\Support\Deployer::logo() }}" alt="" width="32" height="32">
            {{ config('app.name') }}
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navigation" aria-controls="navigation" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navigation">
            <ul class="navbar-nav me-auto">
                @auth
                    <x-nav-item route="index" icon="rocket-takeoff">{{ __('Overview') }}</x-nav-item>
                    @can('create', App\Models\Execution::class)
                        <x-nav-item route="filament.admin.pages.deploy" icon="play">{{ __('Deploy') }}</x-nav-item>
                    @endcan
                    <x-nav-item route="filament.admin.resources.history.index" icon="clock-history">{{ __('History') }}</x-nav-item>
                    <x-nav-item route="filament.admin.resources.activity.index" icon="list-check">{{ __('Activity') }}</x-nav-item>
                    @can('viewAny', App\Models\Webhook::class)
                        <x-nav-item route="filament.admin.resources.webhooks.index" icon="broadcast">{{ __('Webhooks') }}</x-nav-item>
                    @endcan
                    @can('viewAny', App\Models\User::class)
                        <x-nav-item route="filament.admin.resources.users.index" icon="people">{{ __('Users') }}</x-nav-item>
                    @endcan
                @endauth
            </ul>
            <div class="d-flex flex-wrap align-items-center gap-3 my-2 my-md-0">
                <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Color mode') }}">
                    <button type="button" class="btn btn-outline-secondary" data-theme="light" title="{{ __('Light') }}"><i class="bi bi-sun" aria-hidden="true"></i><span class="visually-hidden">{{ __('Light') }}</span></button>
                    <button type="button" class="btn btn-outline-secondary" data-theme="dark" title="{{ __('Dark') }}"><i class="bi bi-moon-stars" aria-hidden="true"></i><span class="visually-hidden">{{ __('Dark') }}</span></button>
                    <button type="button" class="btn btn-outline-secondary" data-theme="auto" title="{{ __('Automatic') }}"><i class="bi bi-circle-half" aria-hidden="true"></i><span class="visually-hidden">{{ __('Automatic') }}</span></button>
                </div>
                @auth
                    <form method="post" action="{{ route('logout') }}" class="d-flex align-items-center gap-2">
                        @csrf
                        <span class="small text-body-secondary">{{ auth()->user()->name }}</span>
                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Sign out') }}</button>
                    </form>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main {{ $attributes->merge(['class' => 'container py-4 flex-grow-1']) }}>
    {{ $slot }}
</main>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    @if(session('success'))
        <x-toast type="success">{{ session('success') }}</x-toast>
    @endif
    @foreach($errors->all() as $error)
        <x-toast type="danger">{{ $error }}</x-toast>
    @endforeach
</div>

<x-zhylon-credits class="border-top" />
</body>
</html>
