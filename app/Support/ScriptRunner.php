<?php

namespace App\Support;

use App\Models\Script;
use Symfony\Component\Process\Process;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class ScriptRunner
{
    /**
     * The command is split into its arguments and executed without a shell.
     *
     * @param  callable(string): void  $onOutput  Receives the output while the command is running
     */
    public function run(Script $script, callable $onOutput): Process
    {
        $process = new Process(CommandLine::parse((string) $script->command), base_path());
        $process->setTimeout((float) config('deployment.script_timeout'));
        $process->run(fn (string $type, string $output) => $onOutput($output));

        return $process;
    }
}
