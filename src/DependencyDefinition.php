<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class DependencyDefinition
{
    public function __construct(
        public string $name,
        public string $constraint,
    ) {
    }
}
