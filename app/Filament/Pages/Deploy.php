<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Executions\ExecutionResource;
use App\Login\LoginSession;
use App\Models\Execution;
use App\Models\Script;
use App\Models\User;
use App\Support\ScriptExecutor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Lists the scripts the user may execute.
 */
class Deploy extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.deploy';

    public static function canAccess(): bool
    {
        return Gate::allows('create', Execution::class);
    }

    public function executeAction(): Action
    {
        return Action::make('execute')
            ->label(__('Deploy'))
            ->icon(Heroicon::RocketLaunch)
            ->color(fn (array $arguments): string => $this->script($arguments)->requires_confirmation ? 'danger' : 'primary')
            ->disabled(fn (array $arguments): bool => $this->lockReason($this->script($arguments)) !== null)
            // Without this, the heading alone would open the dialog for every script.
            ->modal(fn (array $arguments): bool => $this->script($arguments)->requires_confirmation)
            ->requiresConfirmation(fn (array $arguments): bool => $this->script($arguments)->requires_confirmation)
            ->modalHeading(fn (array $arguments): string => __('Deploy :name?', ['name' => $this->script($arguments)->label]))
            ->modalDescription(__('This action is critical. Do you really want to execute it?'))
            ->action(function (array $arguments, ScriptExecutor $executor): void {
                $script = $this->script($arguments);
                Gate::authorize('execute', $script);

                if ($script->requires_confirmation && ! LoginSession::isConfirmed()) {
                    redirect()->setIntendedUrl(self::getUrl());
                    $this->redirect(route('filament.admin.auth.confirm'));

                    return;
                }

                $execution = $executor->queue($script, $this->user());
                $execution->refresh();

                Notification::make()
                    ->title("$script->label: ".$execution->status->getLabel())
                    ->color($execution->status->getColor())
                    ->send();
                $this->redirect(ExecutionResource::getUrl('view', ['record' => $execution]));
            });
    }

    /**
     * Null if the script can be executed now.
     */
    public function lockReason(Script $script): ?string
    {
        $response = Gate::inspect('execute', $script);

        return $response->allowed() ? null : (string) $response->message();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['scripts' => $this->scripts()];
    }

    /**
     * Locked scripts are shown with the reason, scripts for other roles are hidden.
     *
     * @return Collection<int, Script>
     */
    private function scripts(): Collection
    {
        return Script::orderBy('sort_order')->get()->filter(fn (Script $script): bool => $script->allowed_roles->includes($this->user()->role))->toBase();
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function script(array $arguments): Script
    {
        return $this->scripts()->firstWhere('id', $arguments['script'] ?? null) ?? abort(403);
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
