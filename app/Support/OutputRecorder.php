<?php

namespace App\Support;

use App\Models\Execution;

/**
 * Stores the output of a running script, so that it can be followed in the browser.
 */
class OutputRecorder
{
    /**
     * Protects the database against scripts that never stop writing. The log file contains everything.
     */
    private const MAX_BYTES = 10 * 1024 * 1024;

    private string $output = '';

    private float $savedAt = 0;

    private bool $truncated = false;

    public function __construct(private readonly Execution $execution) {}

    public function append(string $output): void
    {
        if ($this->truncated) {
            return;
        }

        $this->output .= $output;
        if (strlen($this->output) > self::MAX_BYTES) {
            $this->output = substr($this->output, 0, self::MAX_BYTES)."\n[The output is too long, see the log file.]\n";
            $this->truncated = true;
        }

        // Writing every line would slow down the script.
        if (microtime(true) - $this->savedAt >= 1) {
            $this->savedAt = microtime(true);
            // The last line may be incomplete and could end within a character.
            $this->save(substr($this->output, 0, (int) strrpos($this->output, "\n")));
        }
    }

    public function finish(): void
    {
        $this->save($this->output);
    }

    private function save(string $output): void
    {
        // Remove the escape sequences for colors and characters that can not be stored by every database.
        $output = preg_replace('/\e\[[0-9;?]*[A-Za-z]/', '', $output);

        $this->execution->update(['output' => str_replace("\0", '', mb_scrub((string) $output, 'UTF-8'))]);
    }
}
