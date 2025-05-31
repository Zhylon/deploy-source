<x-layout :title="__('History')">
    <h1 class="h2 mb-4">{{ __('History') }}</h1>

    @if($executions->isEmpty())
        <p class="text-body-secondary">{{ __('Nothing has been executed yet.') }}</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Action') }}</th>
                        <th scope="col">{{ __('Executed by') }}</th>
                        <th scope="col">{{ __('Date') }}</th>
                        <th scope="col">{{ __('Duration') }}</th>
                        <th scope="col">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($executions as $execution)
                        <tr>
                            <td><a href="{{ route('history.show', $execution) }}">{{ $labels->get($execution->action, $execution->action) }}</a></td>
                            <td>
                                @if($execution->webhook)
                                    <i class="bi bi-broadcast" aria-hidden="true"></i> {{ $execution->webhook->name }}
                                @else
                                    {{ $execution->user->name ?? '-' }}
                                @endif
                            </td>
                            <td><time datetime="{{ $execution->started_at->toIso8601String() }}">{{ $execution->started_at->format('Y-m-d H:i:s') }}</time></td>
                            <td>{{ $execution->finished_at ? (int) $execution->started_at->diffInSeconds($execution->finished_at).' s' : '-' }}</td>
                            <td><span class="badge text-bg-{{ $execution->status->color() }}">{{ $execution->status->label() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $executions->links() }}
    @endif
</x-layout>
