<?php

namespace App\Filament\Resources\Webhooks\Pages;

use App\Filament\Resources\Webhooks\WebhookResource;
use App\Models\Webhook;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Livewire\Attributes\Locked;

class ViewWebhook extends ViewRecord
{
    public const SECRET = 'webhook_secret';

    protected static string $resource = WebhookResource::class;

    /**
     * Only filled directly after the secret was generated.
     */
    #[Locked]
    public ?string $secret = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->secret = session(self::SECRET);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Secret'))
                ->description(__('Copy the secret into the settings of your repository provider. It will not be shown again.'))
                ->columnSpanFull()
                ->visible(fn (): bool => $this->secret !== null)
                ->schema([TextEntry::make('secret')->hiddenLabel()->state(fn (): ?string => $this->secret)->fontFamily('mono')->copyable()]),
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextEntry::make('url')->label(__('URL'))->state(fn (Webhook $record): string => $record->url())->fontFamily('mono')->copyable()->columnSpanFull(),
                TextEntry::make('provider')->formatStateUsing(fn (string $state): string => WebhookResource::providers()[$state] ?? $state),
                TextEntry::make('action')->label(__('Script')),
                TextEntry::make('repository')->placeholder(__('all')),
                TextEntry::make('branch')->placeholder(__('all')),
                IconEntry::make('active')->boolean(),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('regenerate')
                ->label(__('Generate new secret'))
                ->color('gray')
                ->authorize('update')
                ->requiresConfirmation()
                ->modalDescription(__('The current secret becomes invalid. Continue?'))
                ->action(function (Webhook $record): void {
                    $record->update(['secret' => Webhook::generateSecret()]);
                    $this->secret = $record->secret;
                }),
            Action::make('signingToken')
                ->label(__('Enter signing token'))
                ->color('gray')
                ->authorize('update')
                ->visible(fn (Webhook $record): bool => $record->provider === 'gitlab')
                ->modalDescription(__('GitLab generates the signing token in the settings of the webhook. It replaces the current secret.'))
                ->schema([
                    TextInput::make('token')->label(__('Signing token'))->password()->revealable()->required()->maxLength(255)
                        ->regex('/^whsec_[A-Za-z0-9+\/]{16,}={0,2}$/'),
                ])
                ->action(function (Webhook $record, array $data): void {
                    $record->update(['secret' => $data['token']]);
                    $this->secret = null;
                    Notification::make()->title(__('The signing token was saved.'))->success()->send();
                }),
            Action::make('toggle')
                ->label(fn (Webhook $record): string => $record->active ? __('Disable') : __('Enable'))
                ->color('gray')
                ->authorize('update')
                ->action(fn (Webhook $record) => $record->update(['active' => ! $record->active])),
            DeleteAction::make(),
        ];
    }
}
