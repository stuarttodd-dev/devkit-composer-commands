<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use Symfony\Component\Process\Process;

/** @SuppressWarnings("PHPMD.UnusedFormalParameter") */
final readonly class ScriptRunner
{
    public function __construct(
        private string $projectRoot,
        private ?ComposerExecutableResolver $resolver = null,
    ) {
    }

    /**
     * Runs `composer run-script <name>` with inherited env and TTY when supported.
     *
     * @return int exit code
     */
    public function runScript(string $name, ?callable $output = null): int
    {
        $commandLine = ($this->resolver ?? new ComposerExecutableResolver($this->projectRoot))
            ->commandLine(['run-script', $name]);
        $process = new Process($commandLine, $this->projectRoot, null, null, null);

        if (Process::isTtySupported() && defined('STDOUT') && is_resource(STDOUT)) {
            try {
                $process->setTty(true);
            } catch (\RuntimeException) {
                // Windows or non-TTY environment
            }
        }

        if ($output !== null) {
            $process->run($output);

            return $process->getExitCode() ?? 1;
        }

        $process->setTimeout(null);
        $process->run(static function (string $type, string $buffer): void {
            echo $buffer;
        });

        return $process->getExitCode() ?? 1;
    }
}
