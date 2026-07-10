<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

/**
 * @SuppressWarnings("PHPMD.ExcessiveParameterList")
 */
final readonly class FilesystemPathSearch
{
    /** @var list<string> */
    private const array SKIP_DIR_NAMES = [
        'vendor',
        'node_modules',
        '.git',
        '.svn',
        '.hg',
        '.idea',
        '.vscode',
        'cache',
        'Cache',
    ];

    public function __construct(
        private ProjectPathResolver $pathResolver = new ProjectPathResolver(),
    ) {
    }

    /**
     * @return list<FilesystemPathMatch>
     */
    public function search(string $projectRoot, string $term, int $limit = 25): array
    {
        $term = strtolower(trim($term));
        if ($term === '') {
            return [];
        }

        $projectRoot = rtrim($projectRoot, '/\\');
        $realProjectRoot = realpath($projectRoot);
        if ($realProjectRoot === false) {
            return [];
        }

        $matches = [];
        $seen = [];
        $scanned = 0;

        $this->scanDirectory(
            root: $realProjectRoot,
            projectRoot: $realProjectRoot,
            term: $term,
            depth: 0,
            maxDepth: 8,
            limit: $limit,
            matches: $matches,
            seen: $seen,
            scanned: $scanned,
            maxScanned: 3000,
        );

        $this->scanSiblingDirectories(
            projectRoot: $realProjectRoot,
            term: $term,
            limit: $limit,
            matches: $matches,
            seen: $seen,
            scanned: $scanned,
            maxScanned: 3000,
        );

        usort(
            $matches,
            static function (FilesystemPathMatch $left, FilesystemPathMatch $right) use ($term): int {
                $composer = (int) $right->hasComposerJson <=> (int) $left->hasComposerJson;
                if ($composer !== 0) {
                    return $composer;
                }

                $leftExact = (int) (strtolower(basename($left->absolutePath)) === $term)
                    <=> (int) (strtolower(basename($right->absolutePath)) === $term);
                if ($leftExact !== 0) {
                    return $leftExact;
                }

                $depth = substr_count($left->relativePath, '/')
                    <=> substr_count($right->relativePath, '/');
                if ($depth !== 0) {
                    return $depth;
                }

                return strcasecmp($left->relativePath, $right->relativePath);
            },
        );

        return array_slice($matches, 0, $limit);
    }

    public static function looksLikePathInput(string $input): bool
    {
        $input = trim($input);
        if ($input === '') {
            return false;
        }

        if (str_starts_with($input, '.') || str_starts_with($input, '/')) {
            return true;
        }

        if (preg_match('/^[A-Za-z]:[\\\\\\/]/', $input) === 1) {
            return true;
        }

        return str_contains($input, '/') || str_contains($input, '\\');
    }

    /**
     * @param list<FilesystemPathMatch> $matches
     * @param array<string, true>     $seen
     */
    private function scanSiblingDirectories(
        string $projectRoot,
        string $term,
        int $limit,
        array &$matches,
        array &$seen,
        int &$scanned,
        int $maxScanned,
    ): void {
        $parent = dirname($projectRoot);
        if ($parent === $projectRoot) {
            return;
        }

        $projectBase = basename($projectRoot);
        $entries = @scandir($parent);
        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.') {
                continue;
            }

            if ($entry === '..') {
                continue;
            }

            if ($entry === $projectBase) {
                continue;
            }

            if (count($matches) >= $limit || $scanned >= $maxScanned) {
                return;
            }

            $absolute = $parent . DIRECTORY_SEPARATOR . $entry;
            if (! is_dir($absolute)) {
                continue;
            }

            $real = realpath($absolute);
            if ($real === false) {
                continue;
            }

            if (isset($seen[$real])) {
                continue;
            }

            if ($this->nameMatches($entry, $term)) {
                $this->addMatch($projectRoot, $real, $matches, $seen);
            }

            if (in_array($entry, self::SKIP_DIR_NAMES, true)) {
                continue;
            }

            $this->scanDirectory(
                root: $real,
                projectRoot: $projectRoot,
                term: $term,
                depth: 1,
                maxDepth: 3,
                limit: $limit,
                matches: $matches,
                seen: $seen,
                scanned: $scanned,
                maxScanned: $maxScanned,
            );
        }
    }

    /**
     * @param list<FilesystemPathMatch> $matches
     * @param array<string, true>     $seen
     */
    private function scanDirectory(
        string $root,
        string $projectRoot,
        string $term,
        int $depth,
        int $maxDepth,
        int $limit,
        array &$matches,
        array &$seen,
        int &$scanned,
        int $maxScanned,
    ): void {
        if ($depth > $maxDepth || count($matches) >= $limit || $scanned >= $maxScanned) {
            return;
        }

        if (! is_dir($root) || ! is_readable($root)) {
            return;
        }

        $entries = @scandir($root);
        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.') {
                continue;
            }

            if ($entry === '..') {
                continue;
            }

            if ($depth === 0 && in_array($entry, self::SKIP_DIR_NAMES, true)) {
                continue;
            }

            $absolute = $root . DIRECTORY_SEPARATOR . $entry;
            if (! is_dir($absolute)) {
                continue;
            }

            $scanned++;
            if ($scanned > $maxScanned) {
                return;
            }

            $real = realpath($absolute);
            if ($real === false) {
                continue;
            }

            if (isset($seen[$real])) {
                continue;
            }

            if ($this->nameMatches($entry, $term)) {
                $this->addMatch($projectRoot, $real, $matches, $seen);
            }

            if (in_array($entry, self::SKIP_DIR_NAMES, true)) {
                continue;
            }

            $this->scanDirectory(
                root: $real,
                projectRoot: $projectRoot,
                term: $term,
                depth: $depth + 1,
                maxDepth: $maxDepth,
                limit: $limit,
                matches: $matches,
                seen: $seen,
                scanned: $scanned,
                maxScanned: $maxScanned,
            );
        }
    }

    private function nameMatches(string $directoryName, string $term): bool
    {
        return str_contains(strtolower($directoryName), $term);
    }

    /**
     * @param list<FilesystemPathMatch> $matches
     * @param array<string, true>     $seen
     */
    private function addMatch(string $projectRoot, string $absolutePath, array &$matches, array &$seen): void
    {
        $seen[$absolutePath] = true;
        $matches[] = new FilesystemPathMatch(
            relativePath: $this->pathResolver->relativePath($projectRoot, $absolutePath),
            absolutePath: $absolutePath,
            hasComposerJson: is_file($absolutePath . '/composer.json'),
        );
    }
}
