<?php

namespace App\Filament\Resources\Webhooks\Pages;

use App\Filament\Resources\Webhooks\WebhookResource;
use Filament\Resources\Pages\EditRecord;

class EditWebhook extends EditRecord
{
    protected static string $resource = WebhookResource::class;

    protected function getRedirectUrl(): string
    {
        return WebhookResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * The deliveries are shown on the page of the webhook.
     */
    public function getRelationManagers(): array
    {
        return [];
    }
}
