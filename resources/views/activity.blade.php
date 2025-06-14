<x-layout :title="__('Activity')">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0">{{ __('Activity') }}</h1>
        @can('export', App\Models\ActivityLog::class)
            <a class="btn btn-outline-primary" href="{{ route('activity.export', request()->query()) }}"><i class="bi bi-download" aria-hidden="true"></i> {{ __('Export as CSV') }}</a>
        @endcan
    </div>

    <form method="get" action="{{ route('activity.index') }}" class="row g-2 align-items-end mb-4">
        <div class="col-sm-6 col-lg-3">
            <label for="search" class="form-label">{{ __('Search') }}</label>
            <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" maxlength="100">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="type" class="form-label">{{ __('Type') }}</label>
            <select id="type" name="type" class="form-select">
                <option value="">{{ __('All') }}</option>
                @foreach($types as $type)
                    <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="user" class="form-label">{{ __('User') }}</label>
            <select id="user" name="user" class="form-select">
                <option value="">{{ __('All') }}</option>
                @foreach($users as $id => $name)
                    <option value="{{ $id }}" @selected(request('user') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="action" class="form-label">{{ __('Action') }}</label>
            <select id="action" name="action" class="form-select">
                <option value="">{{ __('All') }}</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="from" class="form-label">{{ __('From') }}</label>
            <input type="date" id="from" name="from" value="{{ request('from') }}" class="form-control">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="to" class="form-label">{{ __('To') }}</label>
            <input type="date" id="to" name="to" value="{{ request('to') }}" class="form-control">
        </div>
        <div class="col-lg-6">
            <button type="submit" class="btn btn-primary">{{ __('Filter') }}</button>
            <a class="btn btn-link" href="{{ route('activity.index') }}">{{ __('Reset') }}</a>
        </div>
    </form>

    @if($logs->isEmpty())
        <p class="text-body-secondary">{{ __('There are no entries.') }}</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Date') }}</th>
                        <th scope="col">{{ __('Type') }}</th>
                        <th scope="col">{{ __('Message') }}</th>
                        <th scope="col">{{ __('User') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td><span class="badge text-bg-{{ $log->type->color() }}">{{ $log->type->label() }}</span></td>
                            <td class="text-break">
                                @if($log->context['execution_id'] ?? null)
                                    <a href="{{ route('history.show', $log->context['execution_id']) }}">{{ $log->message }}</a>
                                @else
                                    {{ $log->message }}
                                @endif
                            </td>
                            <td>{{ $log->user->name ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $logs->links() }}
    @endif
</x-layout>
