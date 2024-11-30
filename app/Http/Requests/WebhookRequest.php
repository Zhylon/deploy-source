<?php

namespace App\Http\Requests;

use App\Support\Deployer;
use App\Webhooks\WebhookManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebhookRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(WebhookManager $manager): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', Rule::in(array_keys($manager->providers()))],
            'action' => ['required', Rule::in(Deployer::getScripts()->keys()->all())],
            'repository' => ['nullable', 'string', 'max:255'],
            'branch' => ['nullable', 'string', 'max:255'],
        ];
    }
}
