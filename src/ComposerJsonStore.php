<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use Composer\Json\JsonFile;
use RuntimeException;
use Throwable;

final readonly class ComposerJsonStore
{
    public function __construct(
        private string $composerJsonPath,
    ) {
    }

    public function getPath(): string
    {
        return $this->composerJsonPath;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    public function read(): array
    {
        $file = new JsonFile($this->composerJsonPath);
        try {
            /** @var array<string, mixed> $data */
            $data = $file->read();

            return $data;
        } catch (Throwable $throwable) {
            throw new RuntimeException(
                sprintf('Failed to read %s: %s', $this->composerJsonPath, $throwable->getMessage()),
                0,
                $throwable
            );
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws RuntimeException
     */
    public function write(array $data): void
    {
        $file = new JsonFile($this->composerJsonPath);
        try {
            $file->write($data);
        } catch (Throwable $throwable) {
            throw new RuntimeException(
                sprintf('Failed to write %s: %s', $this->composerJsonPath, $throwable->getMessage()),
                0,
                $throwable
            );
        }
    }

    /**
     * Copy current file to composer.json.bak next to it (overwrite).
     */
    public function backup(): void
    {
        if (! is_readable($this->composerJsonPath)) {
            return;
        }

        $bak = dirname($this->composerJsonPath) . '/composer.json.bak';
        if (! copy($this->composerJsonPath, $bak)) {
            throw new RuntimeException(sprintf('Could not write backup file %s', $bak));
        }
    }
}
