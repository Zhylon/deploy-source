@props(['route', 'icon', 'active' => null])
<li class="nav-item">
    <a @class(['nav-link', 'active' => request()->routeIs($active ?? $route)]) @if(request()->routeIs($active ?? $route)) aria-current="page" @endif href="{{ route($route) }}">
        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $slot }}
    </a>
</li>
