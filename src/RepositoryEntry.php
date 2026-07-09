<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class RepositoryEntry
{
    public function __construct(
        public int $index,
        public string $type,
        public string $url,
    ) {
    }

    public function label(): string
    {
        return sprintf('%s → %s', $this->type, $this->url);
    }
}
