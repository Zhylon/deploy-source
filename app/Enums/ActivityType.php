<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ActivityType: string implements HasColor, HasLabel
{
    case ActionStarted = 'action_started';
    case ActionFinished = 'action_finished';
    case ActionFailed = 'action_failed';
    case WebhookReceived = 'webhook_received';
    case WebhookRejected = 'webhook_rejected';
    case Login = 'login';
    case LoginRejected = 'login_rejected';
    case RoleChanged = 'role_changed';
    case UserActivated = 'user_activated';
    case UserDeactivated = 'user_deactivated';
    case ScriptCreated = 'script_created';
    case ScriptUpdated = 'script_updated';
    case ScriptDeleted = 'script_deleted';
    case ScriptRestored = 'script_restored';
    case ScriptsReordered = 'scripts_reordered';

    public function getLabel(): string
    {
        return __(ucfirst(str_replace('_', ' ', $this->value)));
    }

    public function getColor(): string
    {
        return $this->color() === 'secondary' ? 'gray' : $this->color();
    }

    /**
     * The contextual color of Bootstrap.
     */
    public function color(): string
    {
        return match ($this) {
            self::ActionFinished => 'success',
            self::ActionFailed, self::WebhookRejected, self::LoginRejected => 'danger',
            default => 'secondary',
        };
    }
}
