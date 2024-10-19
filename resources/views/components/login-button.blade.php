@props(['provider', 'confirm' => false])
<a class="btn btn-outline-primary btn-lg fs-6 d-flex align-items-center justify-content-center gap-2" href="{{ route('login.redirect', array_filter(['provider' => $provider->name(), 'confirm' => $confirm ? 1 : null])) }}">
    <i class="bi bi-{{ $provider->icon() }}" aria-hidden="true"></i>
    {{ __('Sign in with :provider', ['provider' => $provider->label()]) }}
</a>
