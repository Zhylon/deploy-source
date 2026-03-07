<?php

namespace App\Jobs;

use App\Models\Script;
use App\Models\Webhook;
use App\Support\ScriptExecutor;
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

    public function __construct(public Webhook $webhook, public PushData $push) {}

    public function handle(ScriptExecutor $executor): void
    {
        Log::channel(config('deployment.logging_channel'))->info('Webhook received', [
            'webhook' => $this->webhook->name,
            'provider' => $this->webhook->provider,
            'repository' => $this->push->repository,
            'branch' => $this->push->branch,
            'commit' => $this->push->commit,
        ]);

        // The limitation to weekdays only applies to users.
        $script = Script::firstWhere(['name' => $this->webhook->action, 'is_active' => true]);
        if (! $script) {
            Log::channel(config('deployment.logging_channel'))->warning("The script \"{$this->webhook->action}\" does not exist or is disabled.");

            return;
        }

        $executor->queue($script, webhook: $this->webhook, push: $this->push);
    }
}
