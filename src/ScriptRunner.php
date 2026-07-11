<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

/** @SuppressWarnings("PHPMD.UnusedFormalParameter") */
final readonly class ScriptRunner
{
    public function __construct(
        private string $projectRoot,
        private ?ComposerScriptExecutor $executor = null,
    ) {
    }

    /**
     * Runs a script defined in composer.json.
     *
     * @return int exit code
     */
    public function runScript(string $name): int
    {
        return ($this->executor ?? new ComposerScriptExecutor($this->projectRoot))->run($name);
    }
}
