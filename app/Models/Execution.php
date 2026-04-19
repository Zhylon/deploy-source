<?php

namespace App\Models;

use App\Enums\ExecutionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $action
 * @property ExecutionStatus $status
 * @property array<string, string>|null $commit
 * @property string|null $output
 * @property int|null $exit_code
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property User|null $user
 * @property Script|null $script
 * @property Webhook|null $webhook
 */
#[Fillable(['action', 'user_id', 'webhook_id', 'status', 'commit', 'output', 'exit_code', 'started_at', 'finished_at'])]
class Execution extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ExecutionStatus::class,
            'commit' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * Lists do not need the output, which may be several megabytes long.
     *
     * @param  Builder<Execution>  $query
     */
    public function scopeSummary(Builder $query): void
    {
        $query->select(['id', 'action', 'user_id', 'webhook_id', 'status', 'commit', 'exit_code', 'started_at', 'finished_at']);
    }

    /**
     * The history also contains scripts that were deleted.
     *
     * @return BelongsTo<Script, $this>
     */
    public function script(): BelongsTo
    {
        return $this->belongsTo(Script::class, 'action', 'name')->withTrashed();
    }

    public function label(): string
    {
        return $this->script->label ?? $this->action;
    }

    /**
     * The name of the webhook or the user.
     */
    public function executor(): string
    {
        return $this->webhook->name ?? $this->user->name ?? '-';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Webhook, $this>
     */
    public function webhook(): BelongsTo
    {
        return $this->belongsTo(Webhook::class);
    }

    public function finish(bool $successful, ?int $exitCode = null): void
    {
        $this->update([
            'status' => $successful ? ExecutionStatus::Succeeded : ExecutionStatus::Failed,
            'exit_code' => $exitCode,
            'finished_at' => now(),
        ]);
    }
}
