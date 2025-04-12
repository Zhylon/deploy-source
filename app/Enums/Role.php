<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Developer = 'developer';
    case Reader = 'reader';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }
}
