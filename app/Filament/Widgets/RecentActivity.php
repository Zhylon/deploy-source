<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Executions\ExecutionResource;
use App\Models\ActivityLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentActivity extends TableWidget
{
    private const int LIMIT = 10;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Recent activity'))
            ->query(fn () => ActivityLog::query()->with('user')->latest('id')->limit(self::LIMIT))
            ->columns([
                TextColumn::make('created_at')->label(__('Date'))->since()->dateTimeTooltip('Y-m-d H:i:s'),
                TextColumn::make('type')->badge(),
                TextColumn::make('message')->wrap(),
                TextColumn::make('user.name')->label(__('User'))->placeholder('-'),
            ])
            ->recordUrl(fn (ActivityLog $record): ?string => isset($record->context['execution_id'])
                ? ExecutionResource::getUrl('view', ['record' => $record->context['execution_id']])
                : null)
            ->paginated(false)
            ->poll(ExecutionResource::pollingInterval());
    }
}
