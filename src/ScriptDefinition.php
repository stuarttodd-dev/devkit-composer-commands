<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

/**
 * Normalised view of a Composer "scripts" entry (string or list of strings).
 */
final readonly class ScriptDefinition
{
    /**
     * @param list<string> $lines
     */
    public function __construct(
        public string $name,
        public array $lines,
    ) {
    }

    /**
     * @return string|string[]
     */
    public function toComposerValue(): string|array
    {
        if (count($this->lines) === 1) {
            return $this->lines[0];
        }

        return $this->lines;
    }

    public function formatForDisplay(): string
    {
        return implode("\n", $this->lines);
    }
}
