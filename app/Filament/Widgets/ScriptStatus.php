<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Executions\ExecutionResource;
use App\Support\TargetStatus;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Shows whether the latest push of every script is deployed.
 */
class ScriptStatus extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Status'))
            ->records($this->rows(...))
            ->columns([
                TextColumn::make('label')->label(__('Script')),
                TextColumn::make('status')->badge()->placeholder('-')
                    ->color(fn (?string $state): string => $state === __('up to date') ? 'success' : 'warning'),
                TextColumn::make('deployed')->wrap()->description(fn (array $record): string => $record['deployed_info']),
                TextColumn::make('latest')->label(__('Latest push'))->wrap()->description(fn (array $record): string => $record['latest_info']),
            ])
            ->paginated(false)
            ->poll(ExecutionResource::pollingInterval())
            ->emptyStateHeading(__('There are no scripts yet.'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rows(): array
    {
        return TargetStatus::all()->map(fn (TargetStatus $target): array => [
            'label' => $target->label,
            'status' => match ($target->isCurrent()) {
                true => __('up to date'),
                false => __('outdated'),
                null => null,
            },
            'deployed' => $target->deployment ? ExecutionResource::commit($target->deployment->commit) : __('never'),
            'deployed_info' => $target->deployment ? $this->info([
                $target->deployment->commit['author'] ?? null, $target->deployment->started_at->format('Y-m-d H:i:s'), $target->deployment->executor(),
            ]) : '',
            'latest' => ExecutionResource::commit($target->source?->last_push),
            'latest_info' => $target->source ? $this->info([
                $target->source->last_push['author'] ?? null, $target->source->last_push_at?->format('Y-m-d H:i:s'), $target->source->last_push['branch'] ?? null,
            ]) : '',
        ])->all();
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    private function info(array $parts): string
    {
        return implode(', ', array_filter($parts));
    }
}
