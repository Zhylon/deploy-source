<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Executions\ExecutionResource;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;

class ActivityController
{
    private const LIMIT = 20;

    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => self::latest()]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function latest(): array
    {
        return ActivityLog::with('user')->latest('id')->limit(self::LIMIT)->get()->map(fn (ActivityLog $log) => [
            'id' => $log->id,
            'message' => $log->message,
            'user' => $log->user?->name,
            'url' => isset($log->context['execution_id']) ? ExecutionResource::getUrl('view', ['record' => $log->context['execution_id']]) : null,
            'color' => $log->type->color(),
            'date' => $log->created_at->toIso8601String(),
        ])->all();
    }
}
