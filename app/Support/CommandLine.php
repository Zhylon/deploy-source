<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Splits a command into its arguments, so that it can be executed without a shell. Quotes and
 * backslashes work like in a shell, but variables, pipes and redirections are not interpreted.
 */
class CommandLine
{
    private const string PART = '\\\\.|"(?:[^"\\\\]|\\\\.)*"|\'[^\']*\'|[^\s"\'\\\\]';

    /**
     * @return non-empty-list<string>
     */
    public static function parse(string $command): array
    {
        $command = trim($command);
        if (! preg_match('/^(?:(?:'.self::PART.')+(?:\s+|$))+$/s', $command)) {
            throw new InvalidArgumentException('The command is empty or contains an unclosed quote.');
        }

        preg_match_all('/(?:'.self::PART.')+/s', $command, $arguments);

        return array_map(fn (string $argument): string => (string) preg_replace_callback('/'.self::PART.'/s', fn (array $part): string => match ($part[0][0]) {
            '\\' => substr($part[0], 1),
            '"' => (string) preg_replace('/\\\\(["\\\\$`])/', '$1', substr($part[0], 1, -1)),
            "'" => substr($part[0], 1, -1),
            default => $part[0],
        }, $argument), $arguments[0]);
    }
}
