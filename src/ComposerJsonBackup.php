<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class ComposerJsonBackup
{
    public function __construct(
        public string $id,
        public string $path,
        public int $createdAt,
        public int $sizeBytes,
        public ?string $note = null,
    ) {
    }

    public function label(): string
    {
        $stamp = date('Y-m-d H:i:s', $this->createdAt);

        if ($this->note !== null && $this->note !== '') {
            return sprintf('%s — %s', $stamp, $this->note);
        }

        return $stamp;
    }
}
