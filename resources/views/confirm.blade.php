<x-layout :title="__('Confirm your identity')" class="d-flex align-items-center justify-content-center">
    <x-login-card :title="__('Confirm your identity')" :text="__('This action is critical. Please sign in again before you execute it.')">
        <x-login-button :provider="$provider" confirm />
        <a class="btn btn-link" href="{{ route('index') }}">{{ __('Cancel') }}</a>
    </x-login-card>
</x-layout>
