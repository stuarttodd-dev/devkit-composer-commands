<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class PackagistSearch
{
    public function __construct(
        private ?string $searchUrlTemplate = null,
    ) {
    }

    /**
     * @return list<array{name: string, description: string}>
     */
    public function search(string $query, int $limit = 10): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $limit = max(1, min($limit, 30));
        $url = $this->searchUrlTemplate
            ?? 'https://packagist.org/search.json?q=' . rawurlencode($query) . '&per_page=' . $limit;

        $json = $this->fetch($url);
        if ($json === null) {
            return [];
        }

        try {
            /** @var array{results?: list<array{name?: string, description?: string}>} $data */
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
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
            ];
        }

        return $results;
    }

    private function fetch(string $url): ?string
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'header' => "Accept: application/json\r\nUser-Agent: devkit-composer-commands\r\n",
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            return null;
        }

        return $body;
    }

    public static function looksLikePackageName(string $input): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9._-]*\/[a-z0-9][a-z0-9._-]*$/i', trim($input));
    }
}
