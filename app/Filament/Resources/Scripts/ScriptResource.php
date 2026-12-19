<?php

namespace App\Filament\Resources\Scripts;

use App\Enums\ActivityType;
use App\Enums\ScriptRoles;
use App\Enums\ScriptType;
use App\Filament\Resources\Scripts\Pages\CreateScript;
use App\Filament\Resources\Scripts\Pages\EditScript;
use App\Filament\Resources\Scripts\Pages\ListScripts;
use App\Http\Middleware\EnsureLoginIsRecent;
use App\Models\Script;
use App\Support\ActivityLogger;
use App\Support\CommandLine;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use UnitEnum;

class ScriptResource extends Resource
{
    protected static ?string $model = Script::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $recordTitleAttribute = 'label';

    protected static bool $isGloballySearchable = false;

    /** Scripts are commands on the server. */
    protected static string|array $routeMiddleware = [EnsureLoginIsRecent::class];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Script'))->columns(2)->columnSpanFull()->schema([
                TextInput::make('label')->required()->maxLength(255),
                TextInput::make('name')->required()->maxLength(255)->alphaDash()->unique()
                    ->helperText(__('Identifies the script in webhooks and in the history.')),
                Textarea::make('description')->maxLength(1000)->columnSpanFull(),
                Select::make('type')->options(ScriptType::class)->required()->live()->selectablePlaceholder(false)->default(ScriptType::Execute),
                TextInput::make('command')->maxLength(5000)->columnSpanFull()
                    ->visible(fn (Get $get): bool => $get('type') === ScriptType::Execute)
                    ->required()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        try {
                            CommandLine::parse((string) $value);
                        } catch (InvalidArgumentException $exception) {
                            $fail($exception->getMessage());
                        }
                    })
                    ->helperText(__('Executed without a shell. Use "sh -c \'...\'" if you need pipes, variables or several commands.')),
                TextInput::make('flag_path')->maxLength(255)->columnSpanFull()
                    ->visible(fn (Get $get): bool => $get('type') === ScriptType::Flag)
                    ->required()
                    ->startsWith('/')
                    ->helperText(__('Absolute path of the file that is created. Another process has to wait for it and remove it.')),
            ]),
            Section::make(__('Permissions'))->columns(2)->columnSpanFull()->schema([
                Select::make('allowed_roles')->label(__('Allowed for'))->options(ScriptRoles::class)->required()->selectablePlaceholder(false)->default(ScriptRoles::Admin),
                CheckboxList::make('allowed_weekdays')->options(self::weekdays())->required()->columns(2)->bulkToggleable()->default(Script::WEEKDAYS)
                    ->helperText(__('Webhooks are not limited to these days.')),
                Toggle::make('requires_confirmation')->helperText(__('Ask for a confirmation and require a recent login.')),
                Toggle::make('is_active')->label(__('Active'))->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->description(fn (Script $script): string => $script->name)->searchable(['label', 'name']),
                TextColumn::make('type')->badge()->color('gray'),
                TextColumn::make('allowed_roles')->label(__('Allowed for')),
                TextColumn::make('allowed_weekdays')->label(__('Weekdays'))
                    ->state(fn (Script $script): string => count($script->allowed_weekdays) === 7
                        ? __('Every day')
                        : collect(self::weekdays())->only($script->allowed_weekdays)->map(fn (string $day): string => substr($day, 0, 3))->implode(', ')),
                IconColumn::make('requires_confirmation')->label(__('Confirmation'))->boolean(),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            // Reordering does not use the model and therefore triggers no events.
            ->afterReordering(fn () => app(ActivityLogger::class)->log(ActivityType::ScriptsReordered, 'The order of the scripts was changed', (int) Auth::id()))
            ->paginated(false)
            ->filters([TrashedFilter::make()])
            ->recordActions([
                EditAction::make()->hidden(fn (Script $script): bool => $script->trashed()),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScripts::route('/'),
            'create' => CreateScript::route('/create'),
            'edit' => EditScript::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function weekdays(): array
    {
        return array_map(fn (string $day): string => __($day), array_combine(Script::WEEKDAYS, ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']));
    }
}
