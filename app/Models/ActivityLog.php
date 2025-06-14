<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property ActivityType $type
 * @property string $message
 * @property int|null $user_id
 * @property array<string, mixed>|null $context
 * @property Carbon $created_at
 * @property User|null $user
 */
class ActivityLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = ['type', 'message', 'user_id', 'context'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'context' => 'array',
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
     * The entries that are deleted by "php artisan model:prune".
     *
     * @return Builder<ActivityLog>
     */
    public function prunable(): Builder
    {
        $days = (int) config('deployment.activity_log_retention_days');

        return $days > 0 ? self::where('created_at', '<', now()->subDays($days)) : self::whereKey([]);
    }
}
