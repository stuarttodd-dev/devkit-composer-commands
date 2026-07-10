<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use Composer\Factory;
use Composer\IO\ConsoleIO;
use Composer\Script\Event as ScriptEvent;
use Composer\Util\Platform;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Helper\HelperSet;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

/**
 * Runs composer.json scripts in-process, always from composer.json in the project root.
 *
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 */
final readonly class ComposerScriptExecutor
{
    public function __construct(
        private string $projectRoot,
    ) {
    }

    /**
     * @return int exit code
     */
    public function run(string $name, bool $devMode = true): int
    {
        $composerJsonPath = $this->projectRoot . '/composer.json';
        if (! is_readable($composerJsonPath)) {
            throw new RuntimeException(sprintf('composer.json is not readable in %s', $this->projectRoot));
        }

        $previousComposer = Platform::getEnv('COMPOSER');
        Platform::putEnv('COMPOSER', 'composer.json');

        $previousCwd = getcwd();
        if ($previousCwd !== false) {
            chdir($this->projectRoot);
        }

        try {
            $output = new ConsoleOutput();
            $input = new ArrayInput([]);
            $io = new ConsoleIO($input, $output, new HelperSet());

            $composer = (new Factory())->createComposer(
                $io,
                $composerJsonPath,
                false,
                $this->projectRoot,
                true,
                false,
            );

            $event = new ScriptEvent($name, $composer, $io, $devMode);
            if (! $composer->getEventDispatcher()->hasEventListeners($event)) {
                throw new InvalidArgumentException(sprintf('Script "%s" is not defined in this package', $name));
            }

            return $composer->getEventDispatcher()->dispatchScript($name, $devMode);
        } finally {
            if ($previousCwd !== false) {
                chdir($previousCwd);
            }

            if ($previousComposer === false || $previousComposer === '') {
                Platform::clearEnv('COMPOSER');
            }

            if ($previousComposer !== false && $previousComposer !== '') {
                Platform::putEnv('COMPOSER', $previousComposer);
            }
        }
    }
}
