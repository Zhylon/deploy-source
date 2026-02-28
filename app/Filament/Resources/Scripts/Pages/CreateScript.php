<?php

namespace App\Filament\Resources\Scripts\Pages;

use App\Filament\Resources\Scripts\ScriptResource;
use App\Models\Script;
use Filament\Resources\Pages\CreateRecord;

class CreateScript extends CreateRecord
{
    protected static string $resource = ScriptResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['sort_order' => (int) Script::max('sort_order') + 1];
    }

    protected function getRedirectUrl(): string
    {
        return ScriptResource::getUrl();
    }
}
