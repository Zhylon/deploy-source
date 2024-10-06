<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - {{ config('app.name') }}</title>
    <style nonce="{{ Vite::cspNonce() }}">
        body { font-family: system-ui, sans-serif; color: #343a40; display: flex; flex-direction: column; min-height: 100vh; margin: 0; }
        main { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 1rem; }
        h1 { font-size: 4rem; margin: 0; }
        a { color: inherit; }
        .zhylon-credits { text-align: center; font-size: .875rem; padding: 1.5rem 0; }
        .zhylon-credits a { margin: 0 .5rem; }
    </style>
</head>
<body>
<main>
    <h1>@yield('code')</h1>
    <p>@yield('message')</p>
</main>
<x-zhylon-credits />
</body>
</html>
