<?php

namespace App\Filament\Resources\Executions;

use App\Enums\ExecutionStatus;
use App\Filament\Resources\Executions\Pages\ListExecutions;
use App\Filament\Resources\Executions\Pages\ViewExecution;
use App\Models\Execution;
use App\Models\Script;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ExecutionResource extends Resource
{
    protected static ?string $model = Execution::class;

    protected static ?string $slug = 'history';

    protected static ?string $navigationLabel = 'History';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 2;

    protected static bool $isGloballySearchable = false;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->scopes('summary')->with(['script', 'user', 'webhook']))
            ->columns([
                TextColumn::make('action')->label(__('Script'))->formatStateUsing(fn (Execution $record): string => $record->label())->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('started_at')->label(__('Started'))->dateTime('Y-m-d H:i:s')->sortable(),
                TextColumn::make('executor')->label(__('Executed by'))->state(fn (Execution $record): string => $record->executor()),
                TextColumn::make('commit')->state(fn (Execution $record): string => self::commit($record->commit))->wrap(),
            ])
            ->defaultSort(fn (Builder $query) => $query->latest('started_at')->latest('id'))
            ->defaultPaginationPageOption(25)
            ->poll(self::pollingInterval())
            ->filters([
                SelectFilter::make('status')->options(ExecutionStatus::class),
                SelectFilter::make('action')->label(__('Script'))->options(fn (): array => Script::withTrashed()->orderBy('sort_order')->pluck('label', 'name')->all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExecutions::route('/'),
            'view' => ViewExecution::route('/{record}'),
        ];
    }

    /**
     * @param  array<string, string>|null  $commit
     */
    public static function commit(?array $commit): string
    {
        if (empty($commit['sha'])) {
            return __('unknown');
        }

        return trim(substr($commit['sha'], 0, 7).' '.Str::limit(Str::before($commit['message'] ?? '', "\n"), 80));
    }

    /**
     * Null disables the automatic update.
     */
    public static function pollingInterval(): ?string
    {
        $seconds = (int) config('deployment.refresh_activity');

        return $seconds > 0 ? "{$seconds}s" : null;
    }
}
