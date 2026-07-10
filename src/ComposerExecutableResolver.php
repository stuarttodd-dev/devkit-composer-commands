<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

final readonly class ComposerExecutableResolver
{
    public function __construct(
        private string $projectRoot,
    ) {
    }

    /**
     * @param list<string> $args arguments after the composer binary
     *
     * @return list<string>
     */
    public function commandLine(array $args): array
    {
        $composerBin = getenv('COMPOSER_BIN');
        if (is_string($composerBin) && $composerBin !== '' && is_file($composerBin)) {
            return $this->prependExecutable($composerBin, $args);
        }

        $finder = new ExecutableFinder();
        $global = $finder->find('composer');
        if ($global !== null) {
            return $this->prependExecutable($global, $args);
        }

        $local = $this->projectRoot . '/vendor/bin/composer';
        if (is_file($local)) {
            return array_merge([PHP_BINARY, $local], $args);
        }

        throw new RuntimeException(
            'Could not find composer executable. Install Composer globally '
            . 'or ensure vendor/bin/composer exists in the project.'
        );
    }

    /**
     * @param list<string> $args
     *
     * @return list<string>
     */
    private function prependExecutable(string $executable, array $args): array
    {
        if (str_ends_with($executable, '.phar')) {
            return array_merge([PHP_BINARY, $executable], $args);
        }

        return array_merge([$executable], $args);
    }
}
