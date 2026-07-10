<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use InvalidArgumentException;

final readonly class RepositoryEditor
{
    public function __construct(
        private RepositoryValidator $validator = new RepositoryValidator(),
    ) {
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return list<RepositoryEntry>
     */
    public function entries(array $composerData): array
    {
        $repositories = $composerData['repositories'] ?? [];
        if (! is_array($repositories)) {
            return [];
        }

        $out = [];
        foreach ($repositories as $index => $repository) {
            if (! is_array($repository)) {
                continue;
            }

            $type = $repository['type'] ?? '';
            $url = $repository['url'] ?? '';
            if (! is_string($type)) {
                continue;
            }

            if (! is_string($url)) {
                continue;
            }

            if ($url === '') {
                continue;
            }

            $out[] = new RepositoryEntry((int) $index, $type, $url);
        }

        return $out;
    }

    public function validate(string $type, string $url, ?string $projectRoot = null): ValidationResult
    {
        return $this->validator->validate($type, $url, $projectRoot);
    }

    public function promptLabel(string $type): string
    {
        return match (strtolower(trim($type))) {
            'path' => 'Repository path or search term (e.g. ../my-package or devkit)',
            default => 'Repository URL',
        };
    }

    public function requiresUrl(string $type): bool
    {
        return $this->validator->requiresUrl($type);
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function add(array $composerData, string $type, string $url, ?string $projectRoot = null): array
    {
        $type = strtolower(trim($type));
        $url = trim($url);

        $validation = $this->validator->validate($type, $url, $projectRoot);
        if (! $validation->valid) {
            throw new InvalidArgumentException($validation->message);
        }

        if (! isset($composerData['repositories']) || ! is_array($composerData['repositories'])) {
            $composerData['repositories'] = [];
        }

        $composerData['repositories'][] = [
            'type' => $type,
            'url' => $url,
        ];

        return $composerData;
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function remove(array $composerData, RepositoryEntry $entry): array
    {
        $repositories = $composerData['repositories'] ?? [];
        if (! is_array($repositories) || ! isset($repositories[$entry->index])) {
            throw new InvalidArgumentException(sprintf('Repository at index %d not found.', $entry->index));
        }

        unset($repositories[$entry->index]);
        $composerData['repositories'] = array_values($repositories);

        return $composerData;
    }
}
