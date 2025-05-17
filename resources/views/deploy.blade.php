<x-layout :title="__('Update Sources', ['app_name' => config('app.name')])">
    <div class="pb-4 text-center">
        <h1 class="h2">{{ __('Update Sources', ['app_name' => config('app.name')]) }}</h1>
        <p class="lead">{{ __('The fastest way to update', ['app_name' => config('app.name')]) }}</p>
    </div>

    <div class="row g-4">
        @can('create', App\Models\Execution::class)
            <div class="col-lg-6">
                @if($canDeploy)
                    <x-vue name="ActionList" :props="[
                        'actions' => $actions,
                        'selected' => old('environment', request('environment')),
                        'defaultView' => config('deployment.view'),
                        'url' => route('deploy'),
                        'token' => csrf_token(),
                    ]" />
                @else
                    <div class="alert alert-warning">
                        {{ __('can not deploy today') }}<br>
                        {{ \App\Support\Deployer::allowedDays()->implode(', ') }}
                    </div>
                @endif
            </div>
        @endcan

        <div @class(['col-lg-6' => auth()->user()->can('create', App\Models\Execution::class), 'col-12'])>
            <x-vue name="CommitList" :props="[
                'commits' => $commits,
                'page' => $currentPage,
                'url' => route('commits'),
                'interval' => (int) config('deployment.refresh_page'),
            ]" />
        </div>

        @if($targets->isNotEmpty())
            <div class="col-12">
                <x-target-status :targets="$targets" />
            </div>
        @endif

        <div class="col-12">
            <x-vue name="ActivityLog" :props="[
                'entries' => $activities,
                'url' => route('activity'),
                'interval' => (int) config('deployment.refresh_activity'),
            ]" />
        </div>
    </div>
</x-layout>
