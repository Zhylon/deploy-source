<?php

namespace App\Http\Controllers;

use App\Enums\ActivityType;
use App\Http\Requests\ActivityLogRequest;
use App\Models\Script;
use App\Models\User;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController
{
    public function index(ActivityLogRequest $request): View
    {
        return view('activity', [
            'logs' => $request->logs()->latest('id')->paginate(50)->withQueryString(),
            'types' => ActivityType::cases(),
            'users' => User::orderBy('name')->pluck('name', 'id'),
            'actions' => Script::withTrashed()->orderBy('sort_order')->pluck('name'),
        ]);
    }

    public function export(ActivityLogRequest $request): StreamedResponse
    {
        $logs = $request->logs();

        return response()->streamDownload(function () use ($logs) {
            $file = fopen('php://output', 'w');
            if ($file === false) {
                return;
            }

            $this->write($file, ['Date', 'Type', 'Message', 'User', 'Details']);
            foreach ($logs->lazyByIdDesc(500) as $log) {
                $this->write($file, [
                    $log->created_at->toIso8601String(),
                    $log->type->value,
                    $log->message,
                    (string) $log->user?->name,
                    (string) json_encode($log->context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                ]);
            }
            fclose($file);
        }, 'activity-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Names and branches are controlled by others and must not be interpreted as formulas by a spreadsheet.
     *
     * @param  resource  $file
     * @param  string[]  $values
     */
    private function write($file, array $values): void
    {
        fputcsv($file, array_map(fn (string $value) => preg_match('/^[=+\-@\t\r]/', $value) ? "'$value" : $value, $values), escape: '');
    }
}
