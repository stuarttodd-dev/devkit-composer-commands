<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class PackagistSearch
{
    public function __construct(
        private ?string $searchUrlTemplate = null,
        private ?string $packageUrlTemplate = null,
    ) {
    }

    public function search(string $query, int $limit = 10, int $page = 1): PackagistSearchPage
    {
        $query = trim($query);
        if ($query === '') {
            return new PackagistSearchPage([], max(1, $page), max(1, $limit), 0, false);
        }

        $limit = max(1, min($limit, 30));
        $page = max(1, $page);
        $url = $this->buildSearchUrl($query, $limit, $page);

        $json = $this->fetch($url);
        if ($json === null) {
            return new PackagistSearchPage([], $page, $limit, null, false);
        }

        try {
            /** @var array{results?: list<array{name?: string, description?: string, downloads?: int|numeric-string, favers?: int|numeric-string}>, total?: int, next?: string} $data */
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new PackagistSearchPage([], $page, $limit, null, false);
        }

        $results = [];
        foreach ($data['results'] ?? [] as $row) {
            $name = $row['name'] ?? null;
            if (! is_string($name)) {
                continue;
            }

            if ($name === '') {
                continue;
            }

            $description = $row['description'] ?? null;
            if (! is_string($description)) {
                $description = '';
            }

            $results[] = [
                'name' => $name,
                'description' => $description,
                'url' => self::packageUrl($name),
                'installs' => $this->parseCount($row['downloads'] ?? 0),
                'stars' => $this->parseCount($row['favers'] ?? 0),
            ];
        }

        usort(
            $results,
            static fn (array $left, array $right): int => self::compareByPopularity($left, $right),
        );

        $total = $data['total'] ?? null;
        if (! is_int($total)) {
            $total = null;
        }

        $next = $data['next'] ?? null;
        $hasNextPage = is_string($next) && $next !== '';

        return new PackagistSearchPage($results, $page, $limit, $total, $hasNextPage);
    }

    /**
     * @return array{name: string, description: string, url: string, installs: int, stars: int}|null
     */
    public function lookup(string $name): ?array
    {
        $name = trim($name);
        if (! self::looksLikePackageName($name)) {
            return null;
        }

        $package = $this->fetchPackage($name);
        if ($package === null) {
            return null;
        }

        $description = $package['description'] ?? null;
        if (! is_string($description)) {
            $description = '';
        }

        $downloads = $package['downloads'] ?? 0;
        if (is_array($downloads)) {
            $downloads = $downloads['total'] ?? 0;
        }

        return [
            'name' => $name,
            'description' => $description,
            'url' => self::packageUrl($name),
            'installs' => $this->parseCount($downloads),
            'stars' => $this->parseCount($package['favers'] ?? 0),
        ];
    }

    /**
     * @return list<PackagistVersionOption>
     */
    public function versions(string $name, int $limit = 20): array
    {
        $name = trim($name);
        if (! self::looksLikePackageName($name)) {
            return [];
        }

        $limit = max(1, min($limit, 50));
        $package = $this->fetchPackage($name);
        if ($package === null) {
            return [];
        }

        /** @var array<string, mixed> $versions */
        $versions = $package['versions'] ?? [];
        $options = [];

        foreach ($versions as $versionData) {
            if (! is_array($versionData)) {
                continue;
            }

            $version = $versionData['version'] ?? null;
            if (! is_string($version)) {
                continue;
            }

            if ($version === '') {
                continue;
            }

            if (! $this->isStableRelease($version)) {
                continue;
            }

            $normalized = $versionData['version_normalized'] ?? $version;
            if (! is_string($normalized)) {
                $normalized = $version;
            }

            $releasedAt = $versionData['time'] ?? null;
            if (! is_string($releasedAt)) {
                $releasedAt = null;
            }

            $options[] = [
                'normalized' => $normalized,
                'option' => new PackagistVersionOption(
                    version: $version,
                    constraint: self::suggestedConstraint($version),
                    releasedAt: $releasedAt,
                ),
            ];
        }

        usort(
            $options,
            static fn (array $left, array $right): int => version_compare($right['normalized'], $left['normalized']),
        );

        return array_map(
            static fn (array $row): PackagistVersionOption => $row['option'],
            array_slice($options, 0, $limit),
        );
    }

    public static function suggestedConstraint(string $version): string
    {
        $version = ltrim(trim($version), 'vV');

        if (preg_match('/^(\d+)\.(\d+)\.(\d+)/', $version, $matches) === 1) {
            return sprintf('^%s.%s.%s', $matches[1], $matches[2], $matches[3]);
        }

        if (preg_match('/^(\d+)\.(\d+)/', $version, $matches) === 1) {
            return sprintf('^%s.%s', $matches[1], $matches[2]);
        }

        return $version;
    }

    public static function packageUrl(string $name): string
    {
        return 'https://packagist.org/packages/' . rawurlencode(trim($name));
    }

    public static function looksLikePackageName(string $input): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9._-]*\/[a-z0-9][a-z0-9._-]*$/i', trim($input));
    }

    /**
     * @param array{installs: int, stars: int} $left
     * @param array{installs: int, stars: int} $right
     */
    public static function compareByPopularity(array $left, array $right): int
    {
        $installs = $right['installs'] <=> $left['installs'];
        if ($installs !== 0) {
            return $installs;
        }

        return $right['stars'] <=> $left['stars'];
    }

    private function buildSearchUrl(string $query, int $limit, int $page): string
    {
        $template = $this->searchUrlTemplate
            ?? 'https://packagist.org/search.json?q={query}&per_page={per_page}&page={page}';

        return str_replace(
            ['{query}', '{per_page}', '{page}'],
            [rawurlencode($query), (string) $limit, (string) $page],
            $template,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchPackage(string $name): ?array
    {
        $url = $this->packageUrlTemplate
            ?? 'https://packagist.org/packages/' . rawurlencode($name) . '.json';

        $json = $this->fetch($url);
        if ($json === null) {
            return null;
        }

        try {
            /** @var array{package?: array<string, mixed>} $data */
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        $package = $data['package'] ?? null;

        return is_array($package) ? $package : null;
    }

    private function isStableRelease(string $version): bool
    {
        if (preg_match('/^(dev-)|@dev$/i', $version) === 1) {
            return false;
        }

        return preg_match('/(?:alpha|beta|rc|dev)/i', $version) !== 1;
    }

    private function fetch(string $url): ?string
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'header' => "Accept: application/json\r\nUser-Agent: devkit-composer-manager\r\n",
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            return null;
        }

        return $body;
    }

    private function parseCount(mixed $value): int
    {
        if (is_int($value)) {
            return max(0, $value);
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        if (is_float($value) || (is_string($value) && is_numeric($value))) {
            return max(0, (int) $value);
        }

        return 0;
    }
}
