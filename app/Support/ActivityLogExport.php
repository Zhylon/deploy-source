<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Writes the activity log as CSV file.
 */
class ActivityLogExport
{
    /**
     * @param  Builder<ActivityLog>  $logs
     */
    public function write(Builder $logs, User $user): void
    {
        $file = fopen('php://output', 'w');
        if ($file === false) {
            return;
        }

        $this->line($file, ['Date', 'Type', 'Message', 'User', 'Details']);
        foreach ($logs->with('user')->lazyByIdDesc(500) as $log) {
            $this->line($file, [
                $log->created_at->toIso8601String(),
                $log->type->value,
                $log->message,
                (string) $log->user?->name,
                (string) json_encode($log->detailsFor($user), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]);
        }
        fclose($file);
    }

    /**
     * Names and branches are controlled by others and must not be interpreted as formulas by a spreadsheet.
     *
     * @param  resource  $file
     * @param  string[]  $values
     */
    private function line($file, array $values): void
    {
        fputcsv($file, array_map(fn (string $value): string => preg_match('/^[=+\-@\t\r]/', $value) ? "'$value" : $value, $values), escape: '');
    }
}
