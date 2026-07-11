<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class PackagistVersionOption
{
    public function __construct(
        public string $version,
        public string $constraint,
        public ?string $releasedAt = null,
    ) {
    }

    public function menuLabel(): string
    {
        $released = $this->releasedAt !== null && $this->releasedAt !== ''
            ? substr($this->releasedAt, 0, 10)
            : '—';

        return sprintf('%s (%s) · %s', $this->version, $this->constraint, $released);
    }
}
