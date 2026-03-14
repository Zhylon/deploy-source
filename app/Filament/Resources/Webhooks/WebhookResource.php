<?php

namespace App\Filament\Resources\Webhooks;

use App\Filament\Resources\Webhooks\Pages\CreateWebhook;
use App\Filament\Resources\Webhooks\Pages\EditWebhook;
use App\Filament\Resources\Webhooks\Pages\ListWebhooks;
use App\Filament\Resources\Webhooks\Pages\ViewWebhook;
use App\Filament\Resources\Webhooks\RelationManagers\DeliveriesRelationManager;
use App\Http\Middleware\EnsureLoginIsRecent;
use App\Models\Script;
use App\Models\Webhook;
use App\Webhooks\WebhookManager;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class WebhookResource extends Resource
{
    protected static ?string $model = Webhook::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isGloballySearchable = false;

    /** Webhooks execute scripts and contain secrets. */
    protected static string|array $routeMiddleware = [EnsureLoginIsRecent::class];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->required()->maxLength(255)->columnSpanFull(),
                Select::make('provider')->options(fn (): array => self::providers())->required()
                    // The URL and the signature belong to the provider.
                    ->disabledOn('edit'),
                Select::make('action')->label(__('Script'))->required()
                    ->options(fn (): array => Script::orderBy('sort_order')->pluck('label', 'name')->all()),
                TextInput::make('repository')->maxLength(255)->placeholder('zhylon/deploy-source')
                    ->helperText(__('Leave empty to accept all repositories, "*" is a wildcard.')),
                TextInput::make('branch')->maxLength(255)->placeholder('main')
                    ->helperText(__('Leave empty to accept all branches, "*" is a wildcard.')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('latestDelivery'))
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('provider')->formatStateUsing(fn (string $state): string => self::providers()[$state] ?? $state),
                TextColumn::make('repository')->state(fn (Webhook $record): string => ($record->repository ?: '*').' : '.($record->branch ?: '*')),
                TextColumn::make('action')->label(__('Script')),
                IconColumn::make('active')->boolean(),
                TextColumn::make('latestDelivery.status')->label(__('Last delivery'))->badge()->placeholder('-'),
                TextColumn::make('latestDelivery.created_at')->label('')->since(),
            ])
            ->defaultSort('name')
            ->emptyStateDescription(__('Webhooks execute a script when commits are pushed to your repository.'));
    }

    public static function getRelations(): array
    {
        return [DeliveriesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebhooks::route('/'),
            'create' => CreateWebhook::route('/create'),
            'view' => ViewWebhook::route('/{record}'),
            'edit' => EditWebhook::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function providers(): array
    {
        return app(WebhookManager::class)->providers();
    }
}
