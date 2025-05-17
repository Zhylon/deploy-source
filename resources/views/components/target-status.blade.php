@props(['targets'])
<h2 class="h4 mb-3">{{ __('Status') }}</h2>
<div class="row row-cols-1 row-cols-lg-2 g-3">
    @foreach($targets as $target)
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <h3 class="card-title h5 d-flex justify-content-between">
                        {{ $target->label }}
                        @if($target->isCurrent() !== null)
                            <span class="badge text-bg-{{ $target->isCurrent() ? 'success' : 'warning' }}">{{ $target->isCurrent() ? __('up to date') : __('outdated') }}</span>
                        @endif
                    </h3>
                    <dl class="mb-0">
                        <dt>{{ __('Deployed') }}</dt>
                        <dd>
                            @if($target->deployment)
                                <x-commit :commit="$target->deployment->commit" /><br>
                                <small class="text-body-secondary">{{ $target->deployment->started_at->format('Y-m-d H:i:s') }}, {{ $target->deployment->webhook->name ?? $target->deployment->user->name ?? '-' }}</small>
                            @else
                                <span class="text-body-secondary">{{ __('never') }}</span>
                            @endif
                        </dd>
                        <dt>{{ __('Latest push') }}</dt>
                        <dd class="mb-0">
                            <x-commit :commit="$target->source?->last_push" />
                            @if($target->source)
                                <br><small class="text-body-secondary">{{ $target->source->last_push_at->format('Y-m-d H:i:s') }}, {{ $target->source->last_push['branch'] }}</small>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    @endforeach
</div>
