<?php

namespace App\Enums;

enum ExecutionStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }

    /**
     * The contextual color of Bootstrap.
     */
    public function color(): string
    {
        return match ($this) {
            self::Queued => 'secondary',
            self::Running => 'info',
            self::Succeeded => 'success',
            self::Failed => 'danger',
        };
    }

    public function isFinished(): bool
    {
        return in_array($this, [self::Succeeded, self::Failed], true);
    }
}
