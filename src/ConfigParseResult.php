<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class ConfigParseResult
{
    /**
     * @param list<string> $adjustments
     */
    public function __construct(
        public mixed $value,
        public array $adjustments = [],
    ) {
    }
}
