<?php

namespace Tests\Unit;

use App\Support\CommandLine;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CommandLineTest extends TestCase
{
    /**
     * @param  string[]  $expected
     */
    #[DataProvider('commands')]
    public function test_commands_are_split_into_arguments(string $command, array $expected): void
    {
        $this->assertSame($expected, CommandLine::parse($command));
    }

    /**
     * @return array<int, array{string, string[]}>
     */
    public static function commands(): array
    {
        return [
            ['/srv/deploy.sh', ['/srv/deploy.sh']],
            ["  deploy.sh  staging\t--force ", ['deploy.sh', 'staging', '--force']],
            ['deploy.sh "my app" \'$HOME "x"\'', ['deploy.sh', 'my app', '$HOME "x"']],
            ['a --name="my app"', ['a', '--name=my app']],
            ['a my\ app ""', ['a', 'my app', '']],
            ['a "say \"hi\" \n"', ['a', 'say "hi" \n']],
            ["sh -c 'cd /srv && ./deploy.sh | tee log'", ['sh', '-c', 'cd /srv && ./deploy.sh | tee log']],
            ['a && b; $(c)', ['a', '&&', 'b;', '$(c)']],
        ];
    }

    #[DataProvider('invalidCommands')]
    public function test_invalid_commands_are_rejected(string $command): void
    {
        $this->expectException(InvalidArgumentException::class);

        CommandLine::parse($command);
    }

    /**
     * @return array<int, array{string}>
     */
    public static function invalidCommands(): array
    {
        return [[''], ['  '], ['a "b'], ["a 'b"], ['a \\']];
    }
}
