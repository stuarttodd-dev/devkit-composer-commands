<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class RepositoryValidator
{
    /** @var list<string> */
    private const array SUPPORTED_TYPES = ['path', 'vcs', 'composer'];

    public function __construct(
        private ProjectPathResolver $pathResolver = new ProjectPathResolver(),
    ) {
    }

    public function validate(string $type, string $url, ?string $projectRoot = null): ValidationResult
    {
        $type = strtolower(trim($type));
        $url = trim($url);

        if (! in_array($type, self::SUPPORTED_TYPES, true)) {
            return ValidationResult::fail(sprintf(
                'Unsupported repository type "%s". Use path, vcs, or composer.',
                $type
            ));
        }

        if ($url === '') {
            return ValidationResult::fail(match ($type) {
                'path' => 'Repository path cannot be empty.',
                default => 'Repository URL cannot be empty.',
            });
        }

        return match ($type) {
            'path' => $this->validatePath($url, $projectRoot),
            'vcs' => $this->validateVcsUrl($url),
            'composer' => $this->validateComposerUrl($url),
        };
    }

    public function validateEntry(RepositoryEntry $entry, ?string $projectRoot = null): ValidationResult
    {
        return $this->validate($entry->type, $entry->url, $projectRoot);
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return list<string>
     */
    public function structureIssues(array $composerData): array
    {
        $repositories = $composerData['repositories'] ?? [];
        if ($repositories === []) {
            return [];
        }

        if (! is_array($repositories)) {
            return ['repositories must be a JSON array.'];
        }

        $issues = [];
        foreach ($repositories as $index => $repository) {
            if (! is_array($repository)) {
                $issues[] = sprintf('Repository #%d is not an object.', $index);

                continue;
            }

            $type = $repository['type'] ?? null;
            $url = $repository['url'] ?? null;

            if (! is_string($type) || trim($type) === '') {
                $issues[] = sprintf('Repository #%d is missing a valid "type".', $index);
            }

            if (! is_string($url) || trim($url) === '') {
                $issues[] = sprintf('Repository #%d is missing a valid "url".', $index);
            }
        }

        return $issues;
    }

    private function validatePath(string $url, ?string $projectRoot): ValidationResult
    {
        if ($this->looksLikeRemoteUrl($url)) {
            return ValidationResult::fail('Path must be a local directory, not an http(s) URL.');
        }

        if (str_contains($url, "\0")) {
            return ValidationResult::fail('Path contains invalid characters.');
        }

        if ($projectRoot === null || trim($projectRoot) === '') {
            return ValidationResult::fail('Cannot validate path without a project directory.');
        }

        $resolved = $this->pathResolver->resolveExistingDirectory($projectRoot, $url);
        if ($resolved === null) {
            return ValidationResult::fail(sprintf('Directory does not exist: %s', $url));
        }

        return ValidationResult::pass();
    }

    private function validateVcsUrl(string $url): ValidationResult
    {
        if ($this->isHttpUrl($url)) {
            return ValidationResult::pass();
        }

        if (preg_match('/^(git|svn|hg):\/\/.+/i', $url) === 1) {
            return ValidationResult::pass();
        }

        if (preg_match('/^[\w.-]+@[\w.-]+:[\w.\/~-]+(\.git)?$/', $url) === 1) {
            return ValidationResult::pass();
        }

        return ValidationResult::fail('Needs to be a valid URL.');
    }

    private function validateComposerUrl(string $url): ValidationResult
    {
        if (! $this->isHttpUrl($url)) {
            return ValidationResult::fail('Needs to be a valid URL.');
        }

        return ValidationResult::pass();
    }

    public function requiresUrl(string $type): bool
    {
        $type = strtolower(trim($type));

        return $type === 'vcs' || $type === 'composer';
    }

    private function isHttpUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return preg_match('/^https?:\/\//i', $url) === 1;
    }

    private function looksLikeRemoteUrl(string $url): bool
    {
        return preg_match('/^https?:\/\//i', $url) === 1;
    }
}
