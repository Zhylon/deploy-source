<?php

namespace Database\Factories;

use App\Models\Webhook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Webhook>
 */
class WebhookFactory extends Factory
{
    public function definition()
    {
        return [
            'provider' => 'bitbucket',
            'name' => 'Staging',
            'secret' => 'secret',
            'repository' => 'zhylon/deploy-source',
            'branch' => 'main',
            'action' => 'staging',
            'active' => true,
        ];
    }
}
