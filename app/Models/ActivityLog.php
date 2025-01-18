<?php

namespace App\Models;

use App\Enums\ActivityType;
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
}
