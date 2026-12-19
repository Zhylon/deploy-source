<?php

namespace App\Observers;

use App\Enums\ActivityType;
use App\Events\ScriptChanged;
use App\Models\Script;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/**
 * Scripts run on the server, so every change has to be comprehensible.
 */
class ScriptObserver
{
    public function created(Script $script): void
    {
        $values = Arr::except($script->attributesToArray(), ['id', 'created_at', 'updated_at']);

        $this->dispatch($script, ActivityType::ScriptCreated, array_map(fn (mixed $value): array => ['old' => null, 'new' => $value], $values));
    }

    public function updated(Script $script): void
    {
        $changes = [];
        foreach (array_keys(Arr::except($script->getChanges(), ['updated_at', 'deleted_at'])) as $attribute) {
            $changes[$attribute] = ['old' => $script->getOriginal($attribute), 'new' => $script->getAttribute($attribute)];
        }

        if ($changes !== []) {
            $this->dispatch($script, ActivityType::ScriptUpdated, $changes);
        }
    }

    public function deleted(Script $script): void
    {
        $this->dispatch($script, ActivityType::ScriptDeleted);
    }

    public function restored(Script $script): void
    {
        $this->dispatch($script, ActivityType::ScriptRestored);
    }

    /**
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    private function dispatch(Script $script, ActivityType $type, array $changes = []): void
    {
        ScriptChanged::dispatch($script, $type, Auth::user(), $changes);
    }
}
