<?php

namespace App\Models;

use App\Enums\ExecutionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $action
 * @property ExecutionStatus $status
 * @property array<string, string>|null $commit
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property User|null $user
 * @property Webhook|null $webhook
 */
class Execution extends Model
{
    public $timestamps = false;

    protected $fillable = ['action', 'user_id', 'webhook_id', 'status', 'commit', 'started_at', 'finished_at'];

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

    public function finish(bool $successful): void
    {
        $this->update([
            'status' => $successful ? ExecutionStatus::Succeeded : ExecutionStatus::Failed,
            'finished_at' => now(),
        ]);
    }
}
