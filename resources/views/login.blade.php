<x-layout :title="__('Login')" class="d-flex align-items-center justify-content-center">
    <x-login-card :title="config('app.name')" :text="__('Sign in to deploy your sources.')">
        @forelse($providers as $provider)
            <x-login-button :provider="$provider" />
        @empty
            <p class="text-body-secondary mb-0">{{ __('No login provider is enabled.') }}</p>
        @endforelse
    </x-login-card>
</x-layout>
