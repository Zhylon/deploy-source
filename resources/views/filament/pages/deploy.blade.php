<x-filament-panels::page>
    <div class="scripts">
        @forelse($scripts as $script)
            <x-filament::section :heading="$script->label" :description="$script->description">
                @if($reason = $this->lockReason($script))
                    <x-filament::badge color="warning" icon="heroicon-m-lock-closed">{{ $reason }}</x-filament::badge>
                @else
                    {{ ($this->executeAction)(['script' => $script->id]) }}
                @endif
            </x-filament::section>
        @empty
            <p>{{ __('There is no script you can execute.') }}</p>
        @endforelse
    </div>

    <style>
        .scripts { display: grid; grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr)); gap: 1.5rem; }
    </style>
</x-filament-panels::page>
