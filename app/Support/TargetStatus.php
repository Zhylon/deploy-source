<?php

namespace App\Support;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\Script;
use App\Models\Webhook;
use Illuminate\Support\Collection;

/**
 * Compares the deployed commit of a target with the latest commit that was pushed to the repository.
 */
class TargetStatus
{
    /**
     * @param  Execution|null  $deployment  The latest successful execution
     * @param  Webhook|null  $source  The webhook that received the latest push
     */
    public function __construct(
        public readonly string $label,
        public readonly ?Execution $deployment,
        public readonly ?Webhook $source,
    ) {}

    /**
     * @return Collection<int, self>
     */
    public static function all(): Collection
    {
        return Script::where('is_active', true)->orderBy('sort_order')->get()->toBase()->map(fn (Script $script): TargetStatus => new self(
            $script->label,
            Execution::summary()->with(['user', 'webhook'])->where(['action' => $script->name, 'status' => ExecutionStatus::Succeeded])->latest('id')->first(),
            self::latestSource($script->name),
        ));
    }

    public static function latestSource(string $action): ?Webhook
    {
        return Webhook::where('action', $action)->whereNotNull('last_push_at')->latest('last_push_at')->latest('id')->first();
    }

    /**
     * Null if one of the commits is unknown.
     */
    public function isCurrent(): ?bool
    {
        $deployed = $this->deployment->commit['sha'] ?? '';
        $latest = $this->source->last_push['sha'] ?? '';

        return $deployed === '' || $latest === '' ? null : $deployed === $latest;
    }
}
