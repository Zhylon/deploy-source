<?php

namespace App\Support;

use Symfony\Component\Process\Process;

/**
 * Runs the commands that are configured in the environment file.
 *
 * @author Tobias Maxham <git@zhylon.net>
 */
class ScriptRunner
{
    /**
     * Never pass user input to this method, the command is executed by a shell.
     */
    public function run(string $command): Process
    {
        $process = Process::fromShellCommandline($command, base_path());
        $process->setTimeout(config('deployment.script_timeout'));
        $process->run();

        return $process;
    }
}
