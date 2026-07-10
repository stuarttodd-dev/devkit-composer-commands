<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use Composer\Json\JsonFile;
use RuntimeException;
use Throwable;

/**
 * Reads and writes the project's composer.json file.
 *
 * This package always targets composer.json in the project root. It does not
 * honour the COMPOSER environment variable or alternate manifest files.
 */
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
     * Load composer.json, validate/repair the structure, and persist fixes when needed.
     *
     * @throws RuntimeException
     */
    public function load(): ComposerJsonRepairResult
    {
        $file = new JsonFile($this->composerJsonPath);
        try {
            /** @var array<string, mixed> $data */
            $data = $file->read();
        } catch (Throwable $throwable) {
            throw new RuntimeException(
                sprintf('Failed to read %s: %s', $this->composerJsonPath, $throwable->getMessage()),
                0,
                $throwable
            );
        }

        $result = (new ComposerJsonRepairer())->repair($data);

        if ($result->changed) {
            $this->backup();
            try {
                $file->write($result->data);
            } catch (Throwable $throwable) {
                throw new RuntimeException(
                    sprintf('Failed to write %s: %s', $this->composerJsonPath, $throwable->getMessage()),
                    0,
                    $throwable
                );
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    public function read(): array
    {
        return $this->load()->data;
    }

    /**
     * Read and repair composer.json in memory without persisting or creating *.bak files.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    public function snapshot(): array
    {
        $file = new JsonFile($this->composerJsonPath);
        try {
            /** @var array<string, mixed> $data */
            $data = $file->read();
        } catch (Throwable $throwable) {
            throw new RuntimeException(
                sprintf('Failed to read %s: %s', $this->composerJsonPath, $throwable->getMessage()),
                0,
                $throwable
            );
        }

        return (new ComposerJsonRepairer())->repair($data)->data;
    }

    /**
     * Repair composer.json, persist fixes, then run composer validate.
     *
     * @throws ComposerJsonValidationException
     * @throws RuntimeException
     */
    public function boot(): ComposerJsonRepairResult
    {
        $result = $this->load();
        $validation = (new ComposerCli(dirname($this->composerJsonPath)))->validate();

        if ($validation['exitCode'] !== 0) {
            throw new ComposerJsonValidationException(
                $validation['output'] !== '' ? $validation['output'] : 'composer validate failed.'
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws RuntimeException
     */
    public function write(array $data): void
    {
        $file = new JsonFile($this->composerJsonPath);
        $result = (new ComposerJsonRepairer())->repair($data);

        try {
            $file->write($result->data);
        } catch (Throwable $throwable) {
            throw new RuntimeException(
                sprintf('Failed to write %s: %s', $this->composerJsonPath, $throwable->getMessage()),
                0,
                $throwable
            );
        }
    }

    /**
     * Repair invalid composer.json on disk (e.g. "config": []) before Composer CLI runs.
     */
    public function repairSchema(): bool
    {
        try {
            return $this->load()->changed;
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * Copy composer.json to composer.json.bak next to it (overwrite).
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
