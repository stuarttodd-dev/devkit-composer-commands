<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class InstalledPackage
{
    public function __construct(
        public string $name,
        public string $type,
        public string $version,
    ) {
    }

    public function isPlugin(): bool
    {
        return $this->type === 'composer-plugin';
    }
}
