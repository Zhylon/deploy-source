<?php

namespace App\Filament\Resources\Webhooks\RelationManagers;

use App\Models\WebhookDelivery;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeliveriesRelationManager extends RelationManager
{
    protected static string $relationship = 'deliveries';

    protected static ?string $title = 'Latest deliveries';

    /** The page is short, so there is nothing to gain. */
    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('Date'))->dateTime('Y-m-d H:i:s'),
                TextColumn::make('status')->badge(),
                TextColumn::make('event')->placeholder('-'),
                TextColumn::make('repository')->state(fn (WebhookDelivery $record): string => trim("$record->repository $record->branch"))->placeholder('-'),
                TextColumn::make('commit')->formatStateUsing(fn (string $state): string => substr($state, 0, 7))->fontFamily('mono')->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading(__('There was no delivery yet.'));
    }
}
