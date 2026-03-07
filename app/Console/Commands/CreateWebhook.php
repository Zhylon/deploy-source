<?php

namespace App\Console\Commands;

use App\Models\Script;
use App\Models\Webhook;
use App\Webhooks\WebhookManager;
use Illuminate\Console\Command;

class CreateWebhook extends Command
{
    protected $signature = 'webhook:create
        {provider : The repository provider}
        {action : The name of the script}
        {--name= : A name to recognize the webhook}
        {--repository= : Only accept pushes to this repository, e.g. "zhylon/deploy-source"}
        {--branch= : Only accept pushes to this branch, e.g. "main" or "release/*"}
        {--secret= : The secret, generated if omitted}';

    protected $description = 'Create a webhook that executes a script when a push arrives';

    public function handle(WebhookManager $manager): int
    {
        $provider = $this->argument('provider');
        $action = $this->argument('action');

        if (! array_key_exists($provider, $manager->providers())) {
            $this->error('Unknown provider. Available: '.implode(', ', array_keys($manager->providers())));

            return self::FAILURE;
        }

        if (! Script::where('name', $action)->exists()) {
            $this->error("There is no script \"$action\".");

            return self::FAILURE;
        }

        $webhook = Webhook::create([
            'provider' => $provider,
            'action' => $action,
            'name' => $this->option('name') ?: "$provider $action",
            'repository' => $this->option('repository'),
            'branch' => $this->option('branch'),
            'secret' => $this->option('secret') ?: Webhook::generateSecret(),
        ]);

        $this->info('Webhook created.');
        $this->line('URL:    '.$webhook->url());
        $this->line('Secret: '.$webhook->secret);

        return self::SUCCESS;
    }
}
