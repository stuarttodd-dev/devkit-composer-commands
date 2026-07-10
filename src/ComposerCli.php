<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use Symfony\Component\Process\Process;

/**
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 * @SuppressWarnings("PHPMD.UnusedFormalParameter")
 */
final readonly class ComposerCli
{
    public function __construct(
        private string $projectRoot,
        private ?ComposerExecutableResolver $resolver = null,
    ) {
    }

    /**
     * @param list<string> $args arguments after composer (e.g. require, remove)
     *
     * @return int exit code
     */
    public function run(array $args, ?callable $output = null, bool $useTty = false): int
    {
        $this->repairComposerJsonSchema();

        $resolver = $this->resolver ?? new ComposerExecutableResolver($this->projectRoot);
        $process = new Process(
            $resolver->commandLine($args),
            $this->projectRoot,
            ComposerProcessEnvironment::create(),
            null,
            null,
        );

        if ($useTty && Process::isTtySupported() && defined('STDOUT') && is_resource(STDOUT)) {
            try {
                $process->setTty(true);
            } catch (\RuntimeException) {
                // Non-TTY environment
            }
        }

        $process->setTimeout(null);

        if ($output !== null) {
            $process->run($output);

            return $process->getExitCode() ?? 1;
        }

        $process->run(static function (string $type, string $buffer): void {
            echo $buffer;
        });

        return $process->getExitCode() ?? 1;
    }

    public function require(string $package, string $constraint, bool $dev = false): int
    {
        $spec = $constraint !== '' ? $package . ':' . $constraint : $package;
        $args = ['require', $spec, '--no-interaction'];
        if ($dev) {
            array_splice($args, 1, 0, ['--dev']);
        }

        return $this->run($args);
    }

    public function remove(string $package, bool $dev = false): int
    {
        $args = ['remove', $package, '--no-interaction'];
        if ($dev) {
            $args[] = '--dev';
        }

        return $this->run($args);
    }

    public function update(): int
    {
        return $this->run(['update', '--no-interaction']);
    }

    /**
     * @return array{exitCode: int, output: string}
     */
    public function validate(): array
    {
        $output = '';
        $exitCode = $this->run(
            ['validate', '--no-check-publish', '--no-check-lock', '--no-interaction'],
            static function (string $type, string $buffer) use (&$output): void {
                $output .= $buffer;
            },
        );

        return [
            'exitCode' => $exitCode,
            'output' => trim($output),
        ];
    }

    private function repairComposerJsonSchema(): void
    {
        $path = $this->projectRoot . '/composer.json';
        if (! is_readable($path)) {
            return;
        }

        (new ComposerJsonStore($path))->repairSchema();
    }
}
