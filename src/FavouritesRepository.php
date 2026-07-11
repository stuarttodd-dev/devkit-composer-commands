<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class FavouritesRepository
{
    public const string EXTRA_KEY = 'devkit-composer-manager';

    /** @var list<string> */
    private const array LEGACY_EXTRA_KEYS = [
        'devkit-composer-ui',
        'devkit-composer-commands',
    ];

    public function __construct(
        private ComposerJsonStore $store,
    ) {
    }

    /**
     * @return list<string>
     */
    public function getFavouriteNames(): array
    {
        $data = $this->store->read();
        $extra = $data['extra'] ?? [];
        if (! is_array($extra)) {
            return [];
        }

        $block = $extra[self::EXTRA_KEY] ?? $this->readLegacyBlock($extra);
        if (! is_array($block)) {
            return [];
        }

        $favourites = $block['favourites'] ?? [];
        if (! is_array($favourites)) {
            return [];
        }

        $names = [];
        foreach ($favourites as $name) {
            if (is_string($name) && $name !== '') {
                $names[] = $name;
            }
        }

        $names = array_values(array_unique($names));
        sort($names, SORT_STRING);

        return $names;
    }

    public function isFavourite(string $name): bool
    {
        return in_array($name, $this->getFavouriteNames(), true);
    }

    public function add(string $name): void
    {
        $names = $this->getFavouriteNames();
        if (in_array($name, $names, true)) {
            return;
        }

        $names[] = $name;
        sort($names, SORT_STRING);
        $this->persist($names);
    }

    public function remove(string $name): void
    {
        $names = array_values(array_filter(
            $this->getFavouriteNames(),
            static fn (string $n): bool => $n !== $name
        ));
        $this->persist($names);
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    private function readLegacyBlock(array $extra): array
    {
        foreach (self::LEGACY_EXTRA_KEYS as $legacyKey) {
            if (isset($extra[$legacyKey]) && is_array($extra[$legacyKey])) {
                return $extra[$legacyKey];
            }
        }

        return [];
    }

    /**
     * @param list<string> $names
     */
    private function persist(array $names): void
    {
        $data = $this->store->read();
        if (! isset($data['extra']) || ! is_array($data['extra'])) {
            $data['extra'] = [];
        }

        if (! isset($data['extra'][self::EXTRA_KEY]) || ! is_array($data['extra'][self::EXTRA_KEY])) {
            $data['extra'][self::EXTRA_KEY] = [];
        }

        foreach (self::LEGACY_EXTRA_KEYS as $legacyKey) {
            unset($data['extra'][$legacyKey]);
        }

        $data['extra'][self::EXTRA_KEY]['favourites'] = $names;
        $this->store->write($data);
    }
}
