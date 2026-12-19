<?php

namespace App\Console\Commands;

use App\Enums\ScriptRoles;
use App\Models\Script;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ImportScripts extends Command
{
    protected $signature = 'scripts:import-env';

    protected $description = 'Copy the scripts from the environment file to the database';

    private const array WEEKDAYS = ['mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7];

    public function handle(): int
    {
        $scripts = $this->map('scripts');
        if ($scripts->isEmpty()) {
            $this->warn('There are no scripts in DEPLOY_SCRIPTS.');

            return self::SUCCESS;
        }

        $labels = $this->map('sources');
        $descriptions = $this->map('descriptions');
        $weekdays = $this->list('limitation')->map(fn (string $day): ?int => self::WEEKDAYS[Str::lower($day)] ?? null)->filter()->unique()->sort()->values()->all();
        $position = (int) Script::max('sort_order');

        // The order of the labels was the order in the user interface.
        foreach ($labels->keys()->intersect($scripts->keys())->merge($scripts->keys())->unique() as $name) {
            if (Script::withTrashed()->where('name', $name)->exists()) {
                $this->line("Skipped \"$name\", it already exists.");

                continue;
            }

            $script = Script::create([
                'name' => $name,
                'label' => $labels->get($name, Str::headline((string) $name)),
                'description' => $descriptions->get($name),
                'command' => $this->command($scripts->get($name)),
                'allowed_roles' => ScriptRoles::AdminAndDeveloper,
                'allowed_weekdays' => $weekdays,
                'requires_confirmation' => $this->list('critical_actions')->contains($name),
                'sort_order' => ++$position,
            ]);
            $this->info("Imported \"$name\": $script->command");
        }

        return self::SUCCESS;
    }

    /**
     * Commands of the environment file were executed by a shell. Keep that for commands that need one.
     */
    private function command(string $command): string
    {
        if (! preg_match('/[|&;<>()$`*?\[\]{}~#\n]|^\w+=/', $command)) {
            return $command;
        }

        return "sh -c '".str_replace("'", "'\\''", $command)."'";
    }

    /**
     * Values are written as "key:value;key:value". Only the first colon separates key and value.
     *
     * @return Collection<string, string>
     */
    private function map(string $key): Collection
    {
        return collect(explode(';', (string) config("deployment.import.$key")))
            ->map(fn (string $item): array => explode(':', $item, 2))
            ->filter(fn (array $item): bool => count($item) === 2)
            ->mapWithKeys(fn (array $item): array => [trim($item[0]) => trim($item[1])]);
    }

    /**
     * @return Collection<int, string>
     */
    private function list(string $key): Collection
    {
        return collect(explode(',', (string) config("deployment.import.$key")))->map(fn (string $item): string => trim($item));
    }
}
