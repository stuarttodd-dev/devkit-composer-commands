<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class ValidationResult
{
    public function __construct(
        public bool $valid,
        public string $message = '',
    ) {
    }

    public static function pass(): self
    {
        return new self(true);
    }

    public static function fail(string $message): self
    {
        return new self(false, $message);
    }

    public function statusLabel(): string
    {
        return $this->valid ? 'valid' : 'invalid';
    }
}
