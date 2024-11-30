<x-layout :title="__('Webhooks')">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0">{{ __('Webhooks') }}</h1>
        <a class="btn btn-primary" href="{{ route('webhooks.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('New webhook') }}</a>
    </div>

    @if($webhooks->isEmpty())
        <p class="text-body-secondary">{{ __('Webhooks execute an action when commits are pushed to your repository.') }}</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Name') }}</th>
                        <th scope="col">{{ __('Provider') }}</th>
                        <th scope="col">{{ __('Repository') }}</th>
                        <th scope="col">{{ __('Action') }}</th>
                        <th scope="col">{{ __('Last delivery') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($webhooks as $webhook)
                        <tr>
                            <td>
                                <a href="{{ route('webhooks.show', $webhook) }}">{{ $webhook->name }}</a>
                                @unless($webhook->active)
                                    <span class="badge text-bg-secondary">{{ __('disabled') }}</span>
                                @endunless
                            </td>
                            <td>{{ $providers[$webhook->provider] ?? $webhook->provider }}</td>
                            <td>{{ $webhook->repository ?: '*' }} : {{ $webhook->branch ?: '*' }}</td>
                            <td>{{ $webhook->action }}</td>
                            <td>
                                @if($webhook->latestDelivery)
                                    <span class="badge text-bg-{{ $webhook->latestDelivery->status->color() }}">{{ $webhook->latestDelivery->status->label() }}</span>
                                    {{ $webhook->latestDelivery->created_at->diffForHumans() }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layout>
