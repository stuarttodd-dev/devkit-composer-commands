<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class ComposerJsonRepairResult
{
    /**
     * @param array<string, mixed> $data
     * @param list<string>       $adjustments
     */
    public function __construct(
        public array $data,
        public bool $changed,
        public array $adjustments = [],
    ) {
    }
}
