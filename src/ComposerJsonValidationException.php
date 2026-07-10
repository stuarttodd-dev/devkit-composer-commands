<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use RuntimeException;

final class ComposerJsonValidationException extends RuntimeException
{
    public function __construct(
        private readonly string $output,
    ) {
        parent::__construct('composer.json failed validation.');
    }

    public function output(): string
    {
        return $this->output;
    }
}
