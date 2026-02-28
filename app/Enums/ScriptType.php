<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ScriptType: string implements HasLabel
{
    /** Run a command. */
    case Execute = 'execute';

    /** Create a file, another process waits for it and does the work. */
    case Flag = 'flag';

    public function getLabel(): string
    {
        return match ($this) {
            self::Execute => __('Execute a command'),
            self::Flag => __('Create a flag file'),
        };
    }
}
