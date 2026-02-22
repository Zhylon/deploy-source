<x-filament-panels::page.simple>
    @if($error)
        <p class="login-error" role="alert">{{ $error }}</p>
    @endif

    <div class="login-providers">
        @forelse($providers as $provider)
            <x-filament::button
                tag="a"
                color="gray"
                size="lg"
                :icon="$provider->icon()"
                :href="route('login.redirect', array_filter(['provider' => $provider->name(), 'confirm' => $confirm ? 1 : null]))"
            >
                {{ __('Sign in with :provider', ['provider' => $provider->label()]) }}
            </x-filament::button>
        @empty
            <p>{{ __('No login provider is enabled.') }}</p>
        @endforelse

        @if($confirm)
            <x-filament::link :href="filament()->getUrl()">{{ __('Cancel') }}</x-filament::link>
        @endif
    </div>

    <style>
        .login-providers { display: grid; gap: .75rem; text-align: center; }
        .login-error { margin-bottom: 1rem; text-align: center; color: var(--danger-600); }
        .dark .login-error { color: var(--danger-400); }
    </style>
</x-filament-panels::page.simple>
