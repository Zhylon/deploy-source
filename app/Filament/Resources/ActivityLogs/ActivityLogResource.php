<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Enums\ActivityType;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Executions\ExecutionResource;
use App\Models\ActivityLog;
use App\Models\Script;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static ?string $slug = 'activity';

    protected static ?string $navigationLabel = 'Activity';

    protected static ?string $modelLabel = 'activity';

    protected static ?string $pluralModelLabel = 'activities';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?int $navigationSort = 3;

    protected static bool $isGloballySearchable = false;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            KeyValueEntry::make('context')->hiddenLabel()->state(fn (ActivityLog $record): array => self::details($record)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')->label(__('Date'))->dateTime('Y-m-d H:i:s'),
                TextColumn::make('type')->badge(),
                TextColumn::make('message')->searchable()->wrap(),
                TextColumn::make('user.name')->label(__('User'))->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(50)
            ->poll(ExecutionResource::pollingInterval())
            ->filters([
                SelectFilter::make('type')->options(ActivityType::class),
                SelectFilter::make('user_id')->label(__('User'))->options(fn (): array => User::orderBy('name')->pluck('name', 'id')->all())->searchable(),
                SelectFilter::make('action')->label(__('Script'))
                    ->options(fn (): array => Script::withTrashed()->orderBy('sort_order')->pluck('label', 'name')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $query, string $name) => $query->where('context->action', $name))),
                Filter::make('date')
                    ->schema([DatePicker::make('from'), DatePicker::make('to')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
                        ->when($data['to'] ?? null, fn (Builder $query, string $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))),
            ])
            ->recordActions([
                ViewAction::make()->label(__('Details'))->modalHeading(fn (ActivityLog $record): string => $record->message)
                    ->visible(fn (ActivityLog $record): bool => self::details($record) !== []),
                Action::make('execution')->label(__('Output'))->icon(Heroicon::OutlinedCommandLine)
                    ->url(fn (ActivityLog $record): string => ExecutionResource::getUrl('view', ['record' => $record->context['execution_id'] ?? 0]))
                    ->visible(fn (ActivityLog $record): bool => isset($record->context['execution_id'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListActivityLogs::route('/')];
    }

    /**
     * @return array<string, string>
     */
    private static function details(ActivityLog $log): array
    {
        /** @var User $user */
        $user = Filament::auth()->user();
        $details = $log->detailsFor($user);
        $text = fn (mixed $value): string => is_string($value) ? $value : (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        foreach ($details['changes'] ?? [] as $attribute => $change) {
            $details[$attribute] = $change['old'] === null ? $text($change['new']) : $text($change['old']).' → '.$text($change['new']);
        }
        unset($details['changes']);

        return array_map($text, $details);
    }
}
