<?php

namespace App\Models;

use App\Enums\ScriptRoles;
use App\Enums\ScriptType;
use App\Observers\ScriptObserver;
use Database\Factories\ScriptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name The key that is used by webhooks and in the history
 * @property string $label
 * @property string|null $description
 * @property ScriptType $type
 * @property string|null $command
 * @property string|null $flag_path
 * @property ScriptRoles $allowed_roles
 * @property array<int, int|string> $allowed_weekdays ISO 8601: 1 is Monday, 7 is Sunday
 * @property bool $requires_confirmation
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'label', 'description', 'type', 'command', 'flag_path', 'allowed_roles', 'allowed_weekdays', 'requires_confirmation', 'is_active', 'sort_order'])]
#[ObservedBy(ScriptObserver::class)]
class Script extends Model
{
    /** @use HasFactory<ScriptFactory> */
    use HasFactory;

    use SoftDeletes;

    public const WEEKDAYS = [1, 2, 3, 4, 5, 6, 7];

    protected $attributes = [
        'type' => 'execute',
        'allowed_roles' => 'admin',
        'allowed_weekdays' => '[1,2,3,4,5,6,7]',
        'requires_confirmation' => false,
        'is_active' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ScriptType::class,
            'allowed_roles' => ScriptRoles::class,
            'allowed_weekdays' => 'array',
            'requires_confirmation' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Whether users may execute the script today, in the timezone of the application.
     */
    public function isAllowedOn(Carbon $date): bool
    {
        return in_array($date->copy()->setTimezone((string) config('app.timezone'))->isoWeekday(), array_map(intval(...), $this->allowed_weekdays), true);
    }
}
