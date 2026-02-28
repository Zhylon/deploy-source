<?php

namespace App\Listeners;

use App\Enums\ActivityType;
use App\Enums\ExecutionStatus;
use App\Events\ActionExecuted;
use App\Events\ActionStarted;
use App\Events\LoginRejected;
use App\Events\LoginSucceeded;
use App\Events\ScriptChanged;
use App\Events\UserChanged;
use App\Events\WebhookReceived;
use App\Events\WebhookRejected;
use App\Models\Execution;
use App\Support\ActivityLogger;

/**
 * Writes the events of the application to the activity log. The methods are discovered by Laravel.
 */
class RecordActivity
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function handleActionStarted(ActionStarted $event): void
    {
        $this->logExecution($event->execution, ActivityType::ActionStarted, 'started');
    }

    public function handleActionExecuted(ActionExecuted $event): void
    {
        $event->execution->status === ExecutionStatus::Succeeded
            ? $this->logExecution($event->execution, ActivityType::ActionFinished, 'finished')
            : $this->logExecution($event->execution, ActivityType::ActionFailed, 'failed');
    }

    public function handleWebhookReceived(WebhookReceived $event): void
    {
        $this->logger->log(ActivityType::WebhookReceived, "Webhook \"{$event->webhook->name}\" received a push to {$event->push->branch}", context: [
            'webhook_id' => $event->webhook->id,
            'repository' => $event->push->repository,
            'branch' => $event->push->branch,
            'commit' => $event->push->commit,
        ]);
    }

    public function handleWebhookRejected(WebhookRejected $event): void
    {
        $this->logger->log(ActivityType::WebhookRejected, "Webhook \"{$event->webhook->name}\" rejected an invalid request", context: [
            'webhook_id' => $event->webhook->id,
            'ip' => $event->ip,
        ]);
    }

    public function handleLoginSucceeded(LoginSucceeded $event): void
    {
        $this->logger->log(ActivityType::Login, "{$event->user->name} signed in", $event->user->id, [
            'provider' => $event->provider,
            'ip' => $event->ip,
        ]);
    }

    public function handleLoginRejected(LoginRejected $event): void
    {
        $this->logger->log(ActivityType::LoginRejected, 'Login of '.($event->email ?: 'an unknown user').' was rejected', context: [
            'provider' => $event->provider,
            'ip' => $event->ip,
        ]);
    }

    public function handleUserChanged(UserChanged $event): void
    {
        $change = match ($event->type) {
            ActivityType::RoleChanged => "The role of {$event->user->name} was changed from {$event->changes['from']} to {$event->changes['to']}",
            ActivityType::UserDeactivated => "{$event->user->name} was deactivated",
            default => "{$event->user->name} was activated",
        };

        $this->logger->log($event->type, $change, $event->actor?->id, ['affected_user_id' => $event->user->id] + $event->changes);
    }

    public function handleScriptChanged(ScriptChanged $event): void
    {
        $verb = str_replace('script_', '', $event->type->value);

        $this->logger->log($event->type, "The script \"{$event->script->label}\" was $verb", $event->actor?->id, array_filter([
            'script_id' => $event->script->id,
            'action' => $event->script->name,
            'changes' => $event->changes,
        ]));
    }

    private function logExecution(Execution $execution, ActivityType $type, string $verb): void
    {
        $this->logger->log($type, "Action \"$execution->action\" $verb", $execution->user_id, array_filter([
            'execution_id' => $execution->id,
            'action' => $execution->action,
            'webhook_id' => $execution->webhook_id,
        ]));
    }
}
