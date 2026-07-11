<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use RuntimeException;

final readonly class ProjectRootResolver
{
    private const int MAX_DEPTH = 64;

    public function __construct(
        private string $startDirectory,
    ) {
    }

    /**
     * @throws \RuntimeException when no composer.json is found upward from start directory
     */
    public function resolve(): string
    {
        $dir = $this->normalizeDirectory($this->startDirectory);
        $depth = 0;

        while ($depth < self::MAX_DEPTH) {
            $composerJson = $dir . '/composer.json';
            if (is_file($composerJson)) {
                return $dir;
            }

            $parent = dirname($dir);
            if ($parent === $dir) {
                break;
            }

            $dir = $parent;
            ++$depth;
        }

        throw new RuntimeException(
            'Could not find composer.json in this directory or any parent (within search depth).'
        );
    }

    private function normalizeDirectory(string $path): string
    {
        $real = realpath($path);
        if ($real !== false) {
            return $real;
        }

        return rtrim($path, DIRECTORY_SEPARATOR);
    }
}
