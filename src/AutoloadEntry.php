<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class AutoloadEntry
{
    public function __construct(
        public string $section,
        public string $type,
        public string $key,
        public string $value,
    ) {
    }

    public function label(): string
    {
        if ($this->type === 'psr-4' || $this->type === 'psr-0') {
            return sprintf('%s → %s', $this->key, $this->value);
        }

        return $this->value;
    }
}
