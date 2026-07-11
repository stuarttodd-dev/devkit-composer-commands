<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use InvalidArgumentException;

final class ConfigEditor
{
    /**
     * @param array<string, mixed> $composerData
     *
     * @return list<ConfigEntry>
     */
    public function entries(array $composerData): array
    {
        $config = $composerData['config'] ?? [];
        if (! is_array($config)) {
            return [];
        }

        $out = [];
        foreach ($config as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            if ($key === '') {
                continue;
            }

            $out[] = new ConfigEntry($key, $value);
        }

        usort($out, static fn (ConfigEntry $a, ConfigEntry $b): int => strcasecmp($a->key, $b->key));

        return $out;
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function set(array $composerData, string $key, mixed $value): array
    {
        $validator = new ConfigValidator();
        $keyResult = $validator->validateKey($key);
        if (! $keyResult->valid) {
            throw new InvalidArgumentException($keyResult->message);
        }

        $key = trim($key);
        $entryResult = $validator->validate(new ConfigEntry($key, $value));
        if (! $entryResult->valid) {
            throw new InvalidArgumentException($entryResult->message);
        }

        if (! isset($composerData['config']) || ! is_array($composerData['config'])) {
            $composerData['config'] = [];
        }

        $composerData['config'][$key] = $value;

        return $composerData;
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return array<string, mixed>
     */
    public function remove(array $composerData, string $key): array
    {
        $config = $composerData['config'] ?? [];
        if (! is_array($config) || ! isset($config[$key])) {
            return $composerData;
        }

        unset($config[$key]);
        if ($config === []) {
            unset($composerData['config']);

            return $composerData;
        }

        $composerData['config'] = $config;

        return $composerData;
    }

    public function parseValue(string $raw): mixed
    {
        $raw = trim($raw);
        if ($raw === 'true') {
            return true;
        }

        if ($raw === 'false') {
            return false;
        }

        if ($raw === 'null') {
            return null;
        }

        if (is_numeric($raw) && ! str_contains($raw, '.')) {
            return (int) $raw;
        }

        if (is_numeric($raw)) {
            return (float) $raw;
        }

        if (
            (str_starts_with($raw, '{') && str_ends_with($raw, '}'))
            || (str_starts_with($raw, '[') && str_ends_with($raw, ']'))
        ) {
            /** @var mixed $decoded */
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

            return $decoded;
        }

        return $raw;
    }

    public function formatValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value) || $value === null) {
            return var_export($value, true);
        }

        return json_encode($value, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function parseForKey(string $key, string $raw): ConfigParseResult
    {
        return (new ConfigValueNormalizer($this))->parseForKey($key, $raw);
    }
}
