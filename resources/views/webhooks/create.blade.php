<x-layout :title="__('New webhook')">
    <h1 class="h2 mb-4">{{ __('New webhook') }}</h1>

    <form method="post" action="{{ route('webhooks.store') }}" class="row g-3">
        @csrf
        <x-form-field name="name" :label="__('Name')" required />
        <x-form-field name="provider" :label="__('Provider')" :options="$providers" required />
        <x-form-field name="repository" :label="__('Repository')" :help="__('Optional, e.g. zhylon/deploy-source. Wildcards are supported.')" />
        <x-form-field name="branch" :label="__('Branch')" :help="__('Optional, e.g. main or release/*')" />
        <x-form-field name="action" :label="__('Action')" :options="$actions" required />

        <div class="col-12">
            <button type="submit" class="btn btn-primary">{{ __('Create webhook') }}</button>
            <a class="btn btn-link" href="{{ route('webhooks.index') }}">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-layout>
