<x-layout :title="__('Login')">
    <div class="py-5 text-center">
        <h2>{{ config('app.name') }}</h2>

        @forelse($providers as $provider)
            <a class="btn btn-primary btn-lg mt-3" href="{{ route('login.redirect', $provider->name()) }}">{{ __('Sign in with :provider', ['provider' => $provider->label()]) }}</a><br>
        @empty
            <p class="lead">{{ __('No login provider is enabled.') }}</p>
        @endforelse
    </div>
</x-layout>
