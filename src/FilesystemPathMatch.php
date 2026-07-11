<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class FilesystemPathMatch
{
    public function __construct(
        public string $relativePath,
        public string $absolutePath,
        public bool $hasComposerJson,
    ) {
    }

    public function menuLabel(): string
    {
        $suffix = $this->hasComposerJson ? ' · composer.json' : '';

        return $this->relativePath . $suffix;
    }
}
