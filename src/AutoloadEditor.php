<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use InvalidArgumentException;

/**
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
final readonly class AutoloadEditor
{
    public const string SECTION_AUTOLOAD = 'autoload';

    public const string SECTION_AUTOLOAD_DEV = 'autoload-dev';

    /** @var list<string> */
    private const array SUPPORTED_TYPES = ['psr-4', 'psr-0', 'classmap', 'files', 'exclude-from-classmap'];

    public function __construct(
        private AutoloadValidator $validator = new AutoloadValidator(),
    ) {
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return list<AutoloadEntry>
     */
    public function entries(array $composerData, string $section = self::SECTION_AUTOLOAD): array
    {
        $this->assertSection($section);
        $autoload = $composerData[$section] ?? [];
        if (! is_array($autoload)) {
            return [];
        }

        $out = [];
        foreach (self::SUPPORTED_TYPES as $type) {
            $block = $autoload[$type] ?? null;
            if ($block === null) {
                continue;
            }

            $out = array_merge($out, $this->entriesForType($section, $type, $block));
        }

        usort($out, static function (AutoloadEntry $a, AutoloadEntry $b): int {
            $type = strcasecmp($a->type, $b->type);
            if ($type !== 0) {
                return $type;
            }

            return strcasecmp($a->key, $b->key);
        });

        return $out;
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function addPsr4(
        array $composerData,
        string $namespace,
        string $path,
        string $section = self::SECTION_AUTOLOAD,
        ?string $projectRoot = null,
    ): array {
        $this->assertSection($section);
        $namespace = $this->normaliseNamespace($namespace);
        $path = trim($path);

        $this->assertValid(
            new AutoloadEntry($section, 'psr-4', $namespace, $path),
            $projectRoot,
        );

        if (! isset($composerData[$section]) || ! is_array($composerData[$section])) {
            $composerData[$section] = [];
        }

        if (! isset($composerData[$section]['psr-4']) || ! is_array($composerData[$section]['psr-4'])) {
            $composerData[$section]['psr-4'] = [];
        }

        $composerData[$section]['psr-4'][$namespace] = $path;

        return $composerData;
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function addPathEntry(
        array $composerData,
        string $type,
        string $path,
        string $section = self::SECTION_AUTOLOAD,
        ?string $projectRoot = null,
    ): array {
        $this->assertSection($section);

        if (! in_array($type, ['classmap', 'files', 'exclude-from-classmap'], true)) {
            throw new InvalidArgumentException(sprintf('Unsupported list autoload type "%s".', $type));
        }

        $path = trim($path);
        if ($path === '') {
            throw new InvalidArgumentException('Path cannot be empty.');
        }

        $this->assertValid(
            new AutoloadEntry($section, $type, '', $path),
            $projectRoot,
        );

        if (! isset($composerData[$section]) || ! is_array($composerData[$section])) {
            $composerData[$section] = [];
        }

        if (! isset($composerData[$section][$type]) || ! is_array($composerData[$section][$type])) {
            $composerData[$section][$type] = [];
        }

        if (! in_array($path, $composerData[$section][$type], true)) {
            $composerData[$section][$type][] = $path;
        }

        return $composerData;
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function updateEntry(
        array $composerData,
        AutoloadEntry $entry,
        string $newValue,
        ?string $projectRoot = null,
    ): array {
        $newValue = trim($newValue);
        $candidate = new AutoloadEntry($entry->section, $entry->type, $entry->key, $newValue);
        $this->assertValid($candidate, $projectRoot);

        if ($entry->type === 'psr-4' || $entry->type === 'psr-0') {
            return $this->updateMapEntry($composerData, $entry, $newValue);
        }

        return $this->updateListEntry($composerData, $entry, $newValue);
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function removeEntry(array $composerData, AutoloadEntry $entry): array
    {
        $section = $entry->section;
        $autoload = $composerData[$section] ?? [];
        if (! is_array($autoload) || ! isset($autoload[$entry->type])) {
            return $composerData;
        }

        $block = $autoload[$entry->type];
        if (! is_array($block)) {
            return $composerData;
        }

        if ($entry->type === 'psr-4' || $entry->type === 'psr-0') {
            unset($block[$entry->key]);
        }

        if ($entry->type !== 'psr-4' && $entry->type !== 'psr-0') {
            $index = (int) $entry->key;
            if (isset($block[$index])) {
                array_splice($block, $index, 1);
            }
        }

        if ($block === []) {
            unset($autoload[$entry->type]);
        }

        if ($block !== []) {
            $autoload[$entry->type] = $block;
        }

        if ($autoload === []) {
            unset($composerData[$section]);

            return $composerData;
        }

        $composerData[$section] = $autoload;

        return $composerData;
    }

    /**
     * @return list<AutoloadEntry>
     */
    private function entriesForType(string $section, string $type, mixed $block): array
    {
        if ($type === 'psr-4' || $type === 'psr-0') {
            if (! is_array($block)) {
                return [];
            }

            $out = [];
            foreach ($block as $key => $value) {
                if (is_string($key) && is_string($value)) {
                    $out[] = new AutoloadEntry($section, $type, $key, $value);
                }
            }

            return $out;
        }

        if (! is_array($block)) {
            return [];
        }

        $out = [];
        foreach ($block as $index => $value) {
            if (is_string($value)) {
                $out[] = new AutoloadEntry($section, $type, (string) $index, $value);
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    private function updateMapEntry(array $composerData, AutoloadEntry $entry, string $newValue): array
    {
        $section = $entry->section;
        $autoload = $composerData[$section] ?? [];
        if (! is_array($autoload)) {
            return $composerData;
        }

        $block = $autoload[$entry->type] ?? [];
        if (! is_array($block) || ! isset($block[$entry->key])) {
            return $composerData;
        }

        $block[$entry->key] = $newValue;
        $autoload[$entry->type] = $block;
        $composerData[$section] = $autoload;

        return $composerData;
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    private function updateListEntry(array $composerData, AutoloadEntry $entry, string $newValue): array
    {
        $section = $entry->section;
        $autoload = $composerData[$section] ?? [];
        if (! is_array($autoload)) {
            return $composerData;
        }

        $block = $autoload[$entry->type] ?? [];
        if (! is_array($block)) {
            return $composerData;
        }

        $index = (int) $entry->key;
        if (! isset($block[$index])) {
            return $composerData;
        }

        $block[$index] = $newValue;
        $autoload[$entry->type] = array_values($block);
        $composerData[$section] = $autoload;

        return $composerData;
    }

    private function normaliseNamespace(string $namespace): string
    {
        $namespace = trim($namespace);
        if ($namespace !== '' && ! str_ends_with($namespace, '\\')) {
            $namespace .= '\\';
        }

        return $namespace;
    }

    private function assertSection(string $section): void
    {
        if ($section !== self::SECTION_AUTOLOAD && $section !== self::SECTION_AUTOLOAD_DEV) {
            throw new InvalidArgumentException(sprintf('Unknown autoload section "%s".', $section));
        }
    }

    private function assertValid(AutoloadEntry $entry, ?string $projectRoot): void
    {
        $result = $this->validator->validate($entry, $projectRoot);
        if (! $result->valid) {
            throw new InvalidArgumentException($result->message);
        }
    }
}
