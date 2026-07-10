<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class AutoloadValidator
{
    public function __construct(
        private ProjectPathResolver $pathResolver = new ProjectPathResolver(),
    ) {
    }

    public function validate(AutoloadEntry $entry, ?string $projectRoot = null): ValidationResult
    {
        return match ($entry->type) {
            'psr-4', 'psr-0' => $this->validatePsrMapping($entry, $projectRoot),
            'classmap', 'files', 'exclude-from-classmap' => $this->validatePathEntry($entry, $projectRoot),
            default => ValidationResult::fail(sprintf('Unknown autoload type "%s".', $entry->type)),
        };
    }

    private function validatePsrMapping(AutoloadEntry $entry, ?string $projectRoot): ValidationResult
    {
        $namespace = trim($entry->key);
        $path = trim($entry->value);

        if ($namespace === '') {
            return ValidationResult::fail('PSR namespace cannot be empty.');
        }

        if ($path === '') {
            return ValidationResult::fail('Autoload directory path cannot be empty.');
        }

        if (preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\]*\\\\?$/', $namespace) !== 1) {
            return ValidationResult::fail('PSR namespace contains invalid characters.');
        }

        if ($this->looksLikeRemoteUrl($path)) {
            return ValidationResult::fail('Autoload path must be local, not a URL.');
        }

        return $this->validateLocalPath($path, $projectRoot, expectDirectory: true);
    }

    private function validatePathEntry(AutoloadEntry $entry, ?string $projectRoot): ValidationResult
    {
        $path = trim($entry->value !== '' ? $entry->value : $entry->key);

        if ($path === '') {
            return ValidationResult::fail('Autoload path cannot be empty.');
        }

        if ($this->looksLikeRemoteUrl($path)) {
            return ValidationResult::fail('Autoload path must be local, not a URL.');
        }

        $expectDirectory = $entry->type === 'classmap' || $entry->type === 'exclude-from-classmap';

        return $this->validateLocalPath($path, $projectRoot, expectDirectory: $expectDirectory);
    }

    private function validateLocalPath(
        string $path,
        ?string $projectRoot,
        bool $expectDirectory,
    ): ValidationResult {
        if ($projectRoot === null || $projectRoot === '') {
            return ValidationResult::pass();
        }

        $resolved = $this->pathResolver->resolve($projectRoot, $path);
        if ($resolved === null) {
            return ValidationResult::fail('Path resolves outside the project directory.');
        }

        if (! file_exists($resolved)) {
            return ValidationResult::fail(sprintf('Path does not exist: %s', $path));
        }

        if ($expectDirectory && ! is_dir($resolved)) {
            return ValidationResult::fail(sprintf('Expected a directory: %s', $path));
        }

        if (! $expectDirectory && ! is_file($resolved) && ! is_dir($resolved)) {
            return ValidationResult::fail(sprintf('Expected a file or directory: %s', $path));
        }

        return ValidationResult::pass();
    }

    private function looksLikeRemoteUrl(string $path): bool
    {
        return preg_match('/^https?:\/\//i', $path) === 1;
    }
}
