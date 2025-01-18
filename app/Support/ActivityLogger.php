<?php

namespace App\Support;

use App\Enums\ActivityType;
use App\Models\ActivityLog;
use Illuminate\Support\Str;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function log(ActivityType $type, string $message, ?int $userId = null, array $context = []): ActivityLog
    {
        return ActivityLog::create([
            'type' => $type,
            'message' => Str::limit($message, 250),
            'user_id' => $userId,
            'context' => $context,
        ]);
    }
}
