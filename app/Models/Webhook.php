<?php

namespace App\Models;

use App\Webhooks\PushData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
 */
class Webhook extends Model
{
    use HasFactory;

    protected $fillable = ['provider', 'name', 'secret', 'repository', 'branch', 'action', 'active'];

    protected $hidden = ['secret'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'active' => 'boolean',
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
}
