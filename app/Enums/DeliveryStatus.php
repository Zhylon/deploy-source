<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DeliveryStatus: string implements HasColor, HasLabel
{
    case Accepted = 'accepted';
    case Ignored = 'ignored';
    case Ping = 'ping';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return __(ucfirst($this->value));
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Accepted => 'success',
            self::Ignored => 'gray',
            self::Ping => 'info',
            self::Rejected => 'danger',
        };
    }
}
