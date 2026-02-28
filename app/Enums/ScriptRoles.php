<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Who may execute a script.
 */
enum ScriptRoles: string implements HasLabel
{
    case Admin = 'admin';
    case AdminAndDeveloper = 'admin+developer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => __('Admins'),
            self::AdminAndDeveloper => __('Admins and developers'),
        };
    }

    public function includes(Role $role): bool
    {
        return $role === Role::Admin || ($this === self::AdminAndDeveloper && $role === Role::Developer);
    }
}
