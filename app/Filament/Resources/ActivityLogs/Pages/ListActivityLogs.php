<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogExport;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    protected static ?string $title = 'Activity';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('Export as CSV'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('export', ActivityLog::class))
                ->action($this->export(...)),
        ];
    }

    /**
     * Contains all entries that match the current filters and the search.
     */
    private function export(ActivityLogExport $export): StreamedResponse
    {
        /** @var Builder<ActivityLog> $logs */
        $logs = $this->getFilteredTableQuery();
        /** @var User $user */
        $user = Filament::auth()->user();

        return response()->streamDownload(
            fn () => $export->write($logs, $user),
            'activity-'.now()->format('Y-m-d').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
