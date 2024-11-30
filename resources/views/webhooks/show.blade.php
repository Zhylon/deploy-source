<x-layout :title="$webhook->name">
    <h1 class="h2 mb-4">
        {{ $webhook->name }}
        @unless($webhook->active)
            <span class="badge text-bg-secondary">{{ __('disabled') }}</span>
        @endunless
    </h1>

    @if(session('secret'))
        <div class="alert alert-warning">
            <p>{{ __('Copy the secret into the settings of your repository provider. It will not be shown again.') }}</p>
            <code class="user-select-all">{{ session('secret') }}</code>
        </div>
    @endif

    <dl class="row">
        <dt class="col-sm-3">{{ __('URL') }}</dt>
        <dd class="col-sm-9"><code class="user-select-all">{{ $webhook->url() }}</code></dd>
        <dt class="col-sm-3">{{ __('Provider') }}</dt>
        <dd class="col-sm-9">{{ $provider }}</dd>
        <dt class="col-sm-3">{{ __('Repository') }}</dt>
        <dd class="col-sm-9">{{ $webhook->repository ?: __('all') }}</dd>
        <dt class="col-sm-3">{{ __('Branch') }}</dt>
        <dd class="col-sm-9">{{ $webhook->branch ?: __('all') }}</dd>
        <dt class="col-sm-3">{{ __('Action') }}</dt>
        <dd class="col-sm-9">{{ $webhook->action }}</dd>
    </dl>

    <div class="d-flex flex-wrap gap-2 mb-5">
        <form method="post" action="{{ route('webhooks.secret', $webhook) }}" data-confirm="{{ __('The current secret becomes invalid. Continue?') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary">{{ __('Generate new secret') }}</button>
        </form>
        <form method="post" action="{{ route('webhooks.toggle', $webhook) }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">{{ $webhook->active ? __('Disable') : __('Enable') }}</button>
        </form>
        <form method="post" action="{{ route('webhooks.destroy', $webhook) }}" data-confirm="{{ __('Do you really want to delete this webhook?') }}">
            @csrf
            @method('delete')
            <button type="submit" class="btn btn-outline-danger">{{ __('Delete') }}</button>
        </form>
    </div>

    <h2 class="h4">{{ __('Latest deliveries') }}</h2>
    @if($deliveries->isEmpty())
        <p class="text-body-secondary">{{ __('There was no delivery yet.') }}</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Date') }}</th>
                        <th scope="col">{{ __('Status') }}</th>
                        <th scope="col">{{ __('Event') }}</th>
                        <th scope="col">{{ __('Repository') }}</th>
                        <th scope="col">{{ __('Commit') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deliveries as $delivery)
                        <tr>
                            <td>{{ $delivery->created_at->format('Y-m-d H:i:s') }}</td>
                            <td><span class="badge text-bg-{{ $delivery->status->color() }}">{{ $delivery->status->label() }}</span></td>
                            <td>{{ $delivery->event }}</td>
                            <td>{{ $delivery->repository }} {{ $delivery->branch }}</td>
                            <td class="font-monospace">{{ substr((string) $delivery->commit, 0, 7) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layout>
