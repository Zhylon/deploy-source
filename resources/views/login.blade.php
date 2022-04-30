<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="//cdn.elnu.de/libs/twitter-bootstrap/4.3.1/css/bootstrap.min.css" crossorigin="anonymous">
    <title>{{ __('Login') }} - {{ config('app.name') }}</title>
</head>
<body>
<div class="container">
    <div class="py-5 text-center">
        <img class="d-block mx-auto mb-4" src="{{ config('deployment.app_logo') }}" alt="" width="72" height="72">
        <h2>{{ config('app.name') }}</h2>
        <a class="btn btn-primary btn-lg mt-4" href="{{ route('login.redirect') }}">{{ __('Sign in with Bitbucket') }}</a>
    </div>
</div>
<x-zhylon-credits />
</body>
</html>
