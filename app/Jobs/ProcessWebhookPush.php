<?php

namespace App\Jobs;

use App\Models\Webhook;
use App\Support\Deployer;
use App\Webhooks\PushData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessWebhookPush implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * A deployment must not be repeated automatically.
     */
    public int $tries = 1;

    public int $timeout;

    public function __construct(public Webhook $webhook, public PushData $push)
    {
        // The script is stopped by its own timeout first.
        $this->timeout = (int) config('deployment.script_timeout') + 30;
    }

    public function handle(): void
    {
        Log::channel(config('deployment.logging_channel'))->info('Webhook received', [
            'webhook' => $this->webhook->name,
            'provider' => $this->webhook->provider,
            'repository' => $this->push->repository,
            'branch' => $this->push->branch,
            'commit' => $this->push->commit,
        ]);

        Deployer::runAction($this->webhook->action, $this->webhook, $this->push);
    }
}
