<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Accepted = 'accepted';
    case Ignored = 'ignored';
    case Ping = 'ping';
    case Rejected = 'rejected';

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
            self::Accepted => 'success',
            self::Ignored => 'secondary',
            self::Ping => 'info',
            self::Rejected => 'danger',
        };
    }
}
