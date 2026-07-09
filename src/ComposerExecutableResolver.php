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
        $local = $this->projectRoot . '/vendor/bin/composer';
        if (is_file($local)) {
            return array_merge([PHP_BINARY, $local], $args);
        }

        $finder = new ExecutableFinder();
        $composer = $finder->find('composer', null, ['./vendor/bin']);
        if ($composer === null) {
            throw new RuntimeException(
                'Could not find composer executable. Install Composer globally '
                . 'or ensure vendor/bin/composer exists in the project.'
            );
        }

        return array_merge([$composer], $args);
    }
}
