<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final class ProjectPathResolver
{
    public function resolve(string $projectRoot, string $path): ?string
    {
        $projectRoot = rtrim($projectRoot, '/\\');
        $path = str_replace('\\', '/', $path);
        $resolved = str_starts_with($path, '/') ? $path : $projectRoot . '/' . $path;

        $realRoot = realpath($projectRoot);
        $realPath = realpath($resolved);

        if ($realRoot === false) {
            return $resolved;
        }

        if ($realPath === false) {
            $parent = realpath(dirname($resolved));
            if ($parent === false) {
                return null;
            }

            return $parent . '/' . basename($resolved);
        }

        if (! str_starts_with($realPath, $realRoot)) {
            return null;
        }

        return $realPath;
    }

    /**
     * Resolve a path repository URL to an existing directory (may be outside the project root).
     */
    public function resolveExistingDirectory(string $projectRoot, string $path): ?string
    {
        $projectRoot = rtrim($projectRoot, '/\\');
        $path = str_replace('\\', '/', $path);
        $resolved = str_starts_with($path, '/') ? $path : $projectRoot . '/' . $path;

        $realPath = realpath($resolved);
        if ($realPath === false || ! is_dir($realPath)) {
            return null;
        }

        return $realPath;
    }

    public function relativePath(string $projectRoot, string $targetPath): string
    {
        $projectReal = realpath($projectRoot);
        $targetReal = realpath($targetPath);

        $projectRoot = str_replace('\\', '/', rtrim($projectReal ?: $projectRoot, '/'));
        $targetPath = str_replace('\\', '/', rtrim($targetReal ?: $targetPath, '/'));

        if (! str_starts_with($targetPath, '/') && $targetReal === false) {
            $targetPath = $projectRoot . '/' . ltrim($targetPath, '/');
        }

        if ($projectRoot === $targetPath) {
            return '.';
        }

        $projectParts = explode('/', $projectRoot);
        $targetParts = explode('/', $targetPath);

        $common = 0;
        $max = min(count($projectParts), count($targetParts));
        while ($common < $max && $projectParts[$common] === $targetParts[$common]) {
            $common++;
        }

        $ups = count($projectParts) - $common;
        $down = array_slice($targetParts, $common);

        if ($ups === 0) {
            return implode('/', $down);
        }

        return str_repeat('../', $ups) . implode('/', $down);
    }
}
