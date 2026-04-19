<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property DeliveryStatus $status
 * @property string|null $event
 * @property string|null $repository
 * @property string|null $branch
 * @property string|null $commit
 * @property Carbon $created_at
 */
#[Fillable(['status', 'event', 'repository', 'branch', 'commit'])]
class WebhookDelivery extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => DeliveryStatus::class];
    }
}
