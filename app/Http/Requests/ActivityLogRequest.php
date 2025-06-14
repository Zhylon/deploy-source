<?php

namespace App\Http\Requests;

use App\Enums\ActivityType;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * The filters of the activity log.
 */
class ActivityLogRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(ActivityType::class)],
            'user' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return Builder<ActivityLog>
     */
    public function logs(): Builder
    {
        $filter = array_filter($this->validated(), fn ($value) => $value !== null) + array_fill_keys(array_keys($this->rules()), null);

        return ActivityLog::with('user')
            ->when($filter['type'], fn (Builder $query, $type) => $query->where('type', $type))
            ->when($filter['user'], fn (Builder $query, $user) => $query->where('user_id', $user))
            ->when($filter['action'], fn (Builder $query, $action) => $query->where('context->action', $action))
            ->when($filter['from'], fn (Builder $query, $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filter['to'], fn (Builder $query, $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->when($filter['search'], fn (Builder $query, $search) => $query->whereLike('message', "%$search%"));
    }
}
