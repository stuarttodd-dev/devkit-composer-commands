<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use InvalidArgumentException;

final class RepositoryEditor
{
    /** @var list<string> */
    private const array SUPPORTED_TYPES = ['path', 'vcs', 'composer'];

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

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function add(array $composerData, string $type, string $url): array
    {
        $type = strtolower(trim($type));
        if (! in_array($type, self::SUPPORTED_TYPES, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unsupported repository type "%s". Use path, vcs, or composer.',
                $type
            ));
        }

        $url = trim($url);
        if ($url === '') {
            throw new InvalidArgumentException('Repository URL cannot be empty.');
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
