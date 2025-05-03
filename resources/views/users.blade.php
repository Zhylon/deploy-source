<x-layout :title="__('Users')">
    <h1 class="h2 mb-4">{{ __('Users') }}</h1>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th scope="col">{{ __('Name') }}</th>
                    <th scope="col">{{ __('Login') }}</th>
                    <th scope="col">{{ __('Last login') }}</th>
                    <th scope="col">{{ __('Role') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                    <tr>
                        <td>
                            {{ $user->name }}<br>
                            <small class="text-body-secondary">{{ $user->email }}</small>
                        </td>
                        <td>{{ $user->socialAccounts->pluck('provider')->unique()->implode(', ') }}</td>
                        <td>{{ $user->last_login_at?->diffForHumans() ?? '-' }}</td>
                        <td>
                            <form method="post" action="{{ route('users.role', $user) }}" class="input-group input-group-sm flex-nowrap" data-confirm="{{ __('Do you really want to change the role of :name?', ['name' => $user->name]) }}">
                                @csrf
                                <select name="role" class="form-select" aria-label="{{ __('Role') }}">
                                    @foreach($roles as $role)
                                        <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-outline-primary">{{ __('Save') }}</button>
                            </form>
                        </td>
                        <td>
                            @if($user->isActive())
                                <form method="post" action="{{ route('users.deactivate', $user) }}" data-confirm="{{ __('Do you really want to deactivate :name?', ['name' => $user->name]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Deactivate') }}</button>
                                </form>
                            @else
                                <form method="post" action="{{ route('users.activate', $user) }}" class="d-flex align-items-center gap-2">
                                    @csrf
                                    <span class="badge text-bg-secondary">{{ $user->deactivated_at ? __('Deactivated') : __('Pending') }}</span>
                                    <button type="submit" class="btn btn-sm btn-outline-success">{{ $user->deactivated_at ? __('Activate') : __('Approve') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</x-layout>
