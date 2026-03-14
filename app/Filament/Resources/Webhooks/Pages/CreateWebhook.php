<?php

namespace App\Filament\Resources\Webhooks\Pages;

use App\Filament\Resources\Webhooks\WebhookResource;
use App\Models\Webhook;
use Filament\Resources\Pages\CreateRecord;

class CreateWebhook extends CreateRecord
{
    protected static string $resource = WebhookResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return ['secret' => Webhook::generateSecret()] + $data;
    }

    protected function afterCreate(): void
    {
        /** @var Webhook $webhook */
        $webhook = $this->getRecord();

        // The next page shows the secret once.
        session()->flash(ViewWebhook::SECRET, $webhook->secret);
    }

    protected function getRedirectUrl(): string
    {
        return WebhookResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
