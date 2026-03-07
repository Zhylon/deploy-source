<x-layout :title="$execution->label()">
    <h1 class="h2 mb-4">{{ $execution->label() }}</h1>

    <dl class="row">
        <dt class="col-sm-3">{{ __('Executed by') }}</dt>
        <dd class="col-sm-9">{{ $execution->webhook->name ?? $execution->user->name ?? '-' }}</dd>
        <dt class="col-sm-3">{{ __('Started') }}</dt>
        <dd class="col-sm-9">{{ $execution->started_at->format('Y-m-d H:i:s') }}</dd>
        @if($execution->finished_at)
            <dt class="col-sm-3">{{ __('Finished') }}</dt>
            <dd class="col-sm-9">{{ $execution->finished_at->format('Y-m-d H:i:s') }}</dd>
        @endif
        @if($execution->exit_code !== null)
            <dt class="col-sm-3">{{ __('Exit code') }}</dt>
            <dd class="col-sm-9">{{ $execution->exit_code }}</dd>
        @endif
        <dt class="col-sm-3">{{ __('Commit') }}</dt>
        <dd class="col-sm-9"><x-commit :commit="$execution->commit" /></dd>
    </dl>

    <x-vue name="ExecutionOutput" :props="[
        'initial' => $output,
        'url' => route('history.output', $execution),
    ]" />
</x-layout>
