@props(['route', 'icon'])
<li class="nav-item">
    <a @class(['nav-link', 'active' => request()->routeIs($route)]) @if(request()->routeIs($route)) aria-current="page" @endif href="{{ route($route) }}">
        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $slot }}
    </a>
</li>
