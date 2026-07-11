<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class ConfigEntry
{
    public function __construct(
        public string $key,
        public mixed $value,
    ) {
    }

    public function preview(): string
    {
        if (is_bool($this->value)) {
            return $this->value ? 'true' : 'false';
        }

        if (is_scalar($this->value)) {
            return (string) $this->value;
        }

        $encoded = json_encode($this->value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return strlen($encoded) > 80 ? substr($encoded, 0, 77) . '...' : $encoded;
    }
}
