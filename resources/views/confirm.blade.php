<x-layout :title="__('Confirm your identity')">
    <div class="py-5 text-center">
        <h2>{{ __('Confirm your identity') }}</h2>
        <p class="lead">{{ __('This action is critical. Please sign in again before you execute it.') }}</p>

        <a class="btn btn-primary btn-lg mt-3" href="{{ route('login.redirect', ['provider' => $provider->name(), 'confirm' => 1]) }}">{{ __('Sign in with :provider', ['provider' => $provider->label()]) }}</a><br>
        <a class="btn btn-link mt-3" href="{{ route('index') }}">{{ __('Cancel') }}</a>
    </div>
</x-layout>
