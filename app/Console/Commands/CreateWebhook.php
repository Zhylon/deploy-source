<?php

namespace App\Console\Commands;

use App\Models\Webhook;
use App\Support\Deployer;
use App\Webhooks\WebhookManager;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateWebhook extends Command
{
    protected $signature = 'webhook:create
        {provider : The repository provider}
        {action : The key of the script in DEPLOY_SCRIPTS}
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
            $this->error("Unknown provider. Available: ".implode(', ', array_keys($manager->providers())));

            return self::FAILURE;
        }

        if (! Deployer::getScripts()->has($action)) {
            $this->error("There is no script \"$action\" in DEPLOY_SCRIPTS.");

            return self::FAILURE;
        }

        $webhook = Webhook::create([
            'provider' => $provider,
            'action' => $action,
            'name' => $this->option('name') ?: "$provider $action",
            'repository' => $this->option('repository'),
            'branch' => $this->option('branch'),
            'secret' => $this->option('secret') ?: Str::random(40),
        ]);

        $this->info('Webhook created.');
        $this->line('URL:    '.$webhook->url());
        $this->line('Secret: '.$webhook->secret);

        return self::SUCCESS;
    }
}
