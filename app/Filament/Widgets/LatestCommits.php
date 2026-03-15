<?php

namespace App\Filament\Widgets;

use App\Support\Deployer;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Livewire\Attributes\Locked;

/**
 * The commits of the configured Bitbucket repository.
 */
class LatestCommits extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    #[Locked]
    public int $commitPage = 1;

    public static function canView(): bool
    {
        return config('deployment.repository.username') && config('deployment.repository.reponame');
    }

    public function table(Table $table): Table
    {
        $seconds = (int) config('deployment.refresh_page');

        return $table
            ->heading(__('Latest commits'))
            ->records(fn (): array => Deployer::getCommits($this->commitPage))
            ->columns([
                TextColumn::make('sha')->label(__('Commit'))->fontFamily('mono')->formatStateUsing(fn (string $state): string => substr($state, 0, 7))
                    ->url(fn (array $record): string => $record['url'], shouldOpenInNewTab: true),
                TextColumn::make('message')->wrap()->icon(fn (array $record): ?Heroicon => $record['merge'] ? Heroicon::OutlinedArrowsPointingIn : null),
                TextColumn::make('author'),
                TextColumn::make('date')->dateTime('Y-m-d H:i:s'),
                TextColumn::make('deployed')->label('')->state(fn (array $record): ?string => $record['deployed'] ? __('deployed') : null)->badge()->color('success'),
            ])
            ->headerActions([
                Action::make('newer')->label(__('Newer'))->color('gray')->disabled(fn (): bool => $this->commitPage === 1)
                    ->action(fn () => $this->showPage($this->commitPage - 1)),
                Action::make('older')->label(__('Older'))->color('gray')
                    ->action(fn () => $this->showPage($this->commitPage + 1)),
            ])
            ->paginated(false)
            ->poll($seconds > 0 ? "{$seconds}s" : null)
            ->emptyStateHeading(__('There are no commits to show.'));
    }

    private function showPage(int $page): void
    {
        $this->commitPage = max(1, $page);
        $this->flushCachedTableRecords();
    }
}
