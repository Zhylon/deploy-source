<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Webhooks\PushData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $provider
 * @property string $name
 * @property string $secret
 * @property string|null $repository
 * @property string|null $branch
 * @property string $action
 * @property bool $active
 * @property array<string, string>|null $last_push
 * @property Carbon|null $last_push_at
 * @property WebhookDelivery|null $latestDelivery
 */
#[Fillable(['provider', 'name', 'secret', 'repository', 'branch', 'action', 'active', 'last_push', 'last_push_at'])]
#[Hidden(['secret'])]
class Webhook extends Model
{
    use HasFactory;

    private const int KEEP_DELIVERIES = 50;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'active' => 'boolean',
            'last_push' => 'array',
            'last_push_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'active' => true,
    ];

    /**
     * Whether the push belongs to the configured repository and branch. Both may contain
     * wildcards ("release/*"), an empty value matches everything.
     */
    public function matches(PushData $push): bool
    {
        return (! $this->repository || Str::is(Str::lower($this->repository), Str::lower($push->repository)))
            && (! $this->branch || Str::is($this->branch, $push->branch));
    }

    public function url(): string
    {
        return route('webhooks.handle', ['provider' => $this->provider, 'webhook' => $this->id]);
    }

    public static function generateSecret(): string
    {
        return Str::random(40);
    }

    /**
     * @return HasMany<WebhookDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    /**
     * @return HasOne<WebhookDelivery, $this>
     */
    public function latestDelivery(): HasOne
    {
        return $this->hasOne(WebhookDelivery::class)->latestOfMany();
    }

    /**
     * Only the latest deliveries are kept, they help to find problems with the configuration.
     */
    public function recordDelivery(DeliveryStatus $status, ?string $event = null, ?PushData $push = null): void
    {
        $this->deliveries()->create([
            'status' => $status,
            'event' => Str::limit((string) $event, 250),
            'repository' => Str::limit((string) $push?->repository, 250),
            'branch' => Str::limit((string) $push?->branch, 250),
            'commit' => Str::limit((string) $push?->commit, 250),
        ]);

        $oldest = $this->deliveries()->latest('id')->skip(self::KEEP_DELIVERIES)->value('id');
        if ($oldest) {
            $this->deliveries()->where('id', '<=', $oldest)->delete();
        }
    }
}
