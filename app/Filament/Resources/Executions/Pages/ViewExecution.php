<?php

namespace App\Filament\Resources\Executions\Pages;

use App\Filament\Resources\Executions\ExecutionResource;
use App\Models\Execution;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Livewire\Attributes\Renderless;

class ViewExecution extends ViewRecord
{
    protected static string $resource = ExecutionResource::class;

    public function getTitle(): string
    {
        return $this->execution()->label();
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextEntry::make('status')->badge(),
                TextEntry::make('executor')->label(__('Executed by'))->state(fn (Execution $record): string => $record->executor()),
                TextEntry::make('exit_code')->placeholder('-'),
                TextEntry::make('started_at')->label(__('Started'))->dateTime('Y-m-d H:i:s'),
                TextEntry::make('finished_at')->label(__('Finished'))->dateTime('Y-m-d H:i:s')->placeholder('-'),
                TextEntry::make('commit')->state(fn (Execution $record): string => ExecutionResource::commit($record->commit)),
            ]),
            Section::make(__('Output'))->columnSpanFull()->schema([
                View::make('filament.executions.output')->viewData(fn (): array => $this->outputSince(0)),
            ]),
        ]);
    }

    /**
     * Only returns the output that the browser does not know yet.
     *
     * @return array{output: string, offset: int, status: string, finished: bool}
     */
    #[Renderless]
    public function outputSince(int $offset): array
    {
        $execution = $this->execution()->refresh();

        return [
            'output' => mb_substr((string) $execution->output, max(0, $offset)),
            'offset' => mb_strlen((string) $execution->output),
            'status' => $execution->status->value,
            'finished' => $execution->status->isFinished(),
        ];
    }

    private function execution(): Execution
    {
        /** @var Execution */
        return $this->getRecord();
    }
}
