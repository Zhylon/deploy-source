<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="//cdn.elnu.de/libs/twitter-bootstrap/4.3.1/css/bootstrap.min.css" crossorigin="anonymous">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>{{ __('Confirm your identity') }} - {{ config('app.name') }}</title>
</head>
<body>
<div class="container">
    <div class="py-5 text-center">
        <img class="d-block mx-auto mb-4" src="{{ config('deployment.app_logo') }}" alt="" width="72" height="72">
        <h2>{{ __('Confirm your identity') }}</h2>
        <p class="lead">{{ __('This action is critical. Please sign in again before you execute it.') }}</p>

        <a class="btn btn-primary btn-lg mt-3" href="{{ route('login.redirect', ['provider' => $provider->name(), 'confirm' => 1]) }}">{{ __('Sign in with :provider', ['provider' => $provider->label()]) }}</a><br>
        <a class="btn btn-link mt-3" href="{{ route('index') }}">{{ __('Cancel') }}</a>
    </div>
</div>
<x-zhylon-credits />
</body>
</html>
