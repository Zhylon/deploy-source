<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Http\Middleware\EnsureLoginIsRecent;
use App\Models\User;
use App\Support\UserManager;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use UnitEnum;

/**
 * Users are created by their first login and are never deleted, because they belong to the history.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static bool $isGloballySearchable = false;

    protected static string|array $routeMiddleware = [EnsureLoginIsRecent::class];

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('socialAccounts'))
            ->columns([
                TextColumn::make('name')->description(fn (User $record): string => $record->email)->searchable(['name', 'email'])->sortable(),
                TextColumn::make('role')->badge()->color('gray'),
                TextColumn::make('status')->badge()
                    ->state(fn (User $record): string => match (true) {
                        $record->isActive() => __('Active'),
                        $record->deactivated_at !== null => __('Deactivated'),
                        default => __('Pending'),
                    })
                    ->color(fn (User $record): string => $record->isActive() ? 'success' : 'warning'),
                TextColumn::make('provider')->label(__('Login'))->state(fn (User $record): string => $record->socialAccounts->pluck('provider')->unique()->implode(', ')),
                TextColumn::make('last_login_at')->label(__('Last login'))->since()->placeholder('-')->sortable(),
            ])
            ->defaultSort('name')
            ->filters([SelectFilter::make('role')->options(Role::class)])
            ->recordActions([
                Action::make('role')
                    ->label(__('Change role'))
                    ->icon(Heroicon::OutlinedKey)
                    ->authorize('update')
                    ->modalHeading(fn (User $record): string => __('Change the role of :name', ['name' => $record->name]))
                    ->fillForm(fn (User $record): array => ['role' => $record->role])
                    ->schema([Select::make('role')->options(Role::class)->required()->selectablePlaceholder(false)])
                    ->action(fn (User $record, array $data, UserManager $manager, Component $livewire, Action $action) => self::save(
                        fn () => $manager->changeRole($record, $data['role']), $livewire, $action
                    )),
                Action::make('deactivate')
                    ->label(__('Deactivate'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('danger')
                    ->authorize('update')
                    ->visible(fn (User $record): bool => $record->isActive())
                    ->requiresConfirmation()
                    ->modalDescription(fn (User $record): string => __('Do you really want to deactivate :name?', ['name' => $record->name]))
                    ->action(fn (User $record, UserManager $manager, Component $livewire, Action $action) => self::save(
                        fn () => $manager->deactivate($record), $livewire, $action
                    )),
                Action::make('activate')
                    ->label(fn (User $record): string => $record->deactivated_at ? __('Activate') : __('Approve'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->authorize('update')
                    ->hidden(fn (User $record): bool => $record->isActive())
                    ->action(fn (User $record, UserManager $manager) => $manager->activate($record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListUsers::route('/')];
    }

    /**
     * @param  Closure(): void  $change
     */
    private static function save(Closure $change, Component $livewire, Action $action): void
    {
        try {
            $change();
        } catch (ValidationException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();
            $action->halt();
        }

        // Admins may have removed their own permission.
        /** @var User $user */
        $user = Filament::auth()->user();
        if (Gate::forUser($user->refresh())->denies('viewAny', User::class)) {
            $livewire->redirect((string) Filament::getUrl());
        }
    }
}
