<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use InvalidArgumentException;
use JsonException;

/**
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
final readonly class ConfigValueNormalizer
{
    public function __construct(
        private ConfigEditor $editor = new ConfigEditor(),
        private ConfigValidator $validator = new ConfigValidator(),
    ) {
    }

    /**
     * @throws InvalidArgumentException when value cannot be normalized for the key
     * @throws JsonException when JSON cannot be parsed or repaired
     */
    public function parseForKey(string $key, string $raw): ConfigParseResult
    {
        $key = trim($key);
        $raw = trim($raw);
        $adjustments = [];

        if ($raw === '') {
            throw new InvalidArgumentException('Value cannot be empty.');
        }

        $parsed = $this->parseRaw($key, $raw, $adjustments);
        $normalized = $this->normalizeForKey($key, $parsed, $adjustments);

        $validation = $this->validator->validate(new ConfigEntry($key, $normalized));
        if (! $validation->valid) {
            throw new InvalidArgumentException($validation->message);
        }

        return new ConfigParseResult($normalized, $adjustments);
    }

    /**
     * @param list<string> $adjustments
     */
    private function parseRaw(string $key, string $raw, array &$adjustments): mixed
    {
        if ($key === 'allow-plugins' && PackagistSearch::looksLikePackageName($raw)) {
            $adjustments[] = sprintf('Treated "%s" as {"%s": true}.', $raw, $raw);

            return [$raw => true];
        }

        if (
            $key === 'allow-plugins'
            && preg_match(
                '/^([a-z0-9][a-z0-9._-]*\/[a-z0-9][a-z0-9._-]*)\s*[:=]\s*(.+)$/i',
                $raw,
                $matches,
            ) === 1
        ) {
            $package = $matches[1];
            $flag = $this->editor->parseValue(trim($matches[2]));
            $adjustments[] = sprintf('Parsed package assignment for "%s".', $package);

            return [$package => $flag];
        }

        try {
            return $this->editor->parseValue($raw);
        } catch (JsonException $jsonException) {
            $repaired = $this->repairJson($raw);
            if ($repaired !== $raw) {
                $adjustments[] = 'Repaired JSON formatting (quotes, trailing commas).';

                return $this->editor->parseValue($repaired);
            }

            throw $jsonException;
        }
    }

    /**
     * @param list<string> $adjustments
     */
    private function normalizeForKey(string $key, mixed $value, array &$adjustments): mixed
    {
        return match ($key) {
            'allow-plugins' => $this->normalizeAllowPlugins($value, $adjustments),
            'platform' => $this->normalizePlatform($value, $adjustments),
            'preferred-install' => $this->normalizePreferredInstall($value),
            'discard-changes' => $this->normalizeDiscardChanges($value),
            default => $value,
        };
    }

    /**
     * @param list<string> $adjustments
     *
     * @return array<string, bool>
     */
    private function normalizeAllowPlugins(mixed $value, array &$adjustments): array
    {
        if (! is_array($value)) {
            throw new InvalidArgumentException('allow-plugins must be a JSON object of package => true/false.');
        }

        if ($value === []) {
            return [];
        }

        if (array_is_list($value)) {
            $normalized = [];
            foreach ($value as $item) {
                if (! is_string($item) || ! PackagistSearch::looksLikePackageName($item)) {
                    throw new InvalidArgumentException(
                        'allow-plugins list entries must be package names (vendor/package).'
                    );
                }

                $normalized[$item] = true;
            }

            $adjustments[] = 'Converted package list to an object with true values.';

            return $normalized;
        }

        $normalized = [];
        foreach ($value as $package => $allowed) {
            if (! is_string($package) || trim($package) === '') {
                throw new InvalidArgumentException('allow-plugins keys must be non-empty package names.');
            }

            if ($package !== '*' && ! PackagistSearch::looksLikePackageName($package)) {
                throw new InvalidArgumentException(sprintf(
                    'Invalid plugin package name "%s". Use vendor/package or "*".',
                    $package,
                ));
            }

            $bool = $this->coerceBool($allowed);
            if ($bool === null) {
                throw new InvalidArgumentException(sprintf(
                    'allow-plugins["%s"] must be true or false.',
                    $package,
                ));
            }

            if ($bool !== $allowed) {
                $adjustments[] = sprintf('Coerced allow-plugins["%s"] to %s.', $package, $bool ? 'true' : 'false');
            }

            $normalized[$package] = $bool;
        }

        return $normalized;
    }

    /**
     * @param list<string> $adjustments
     *
     * @return array<string, string>
     */
    private function normalizePlatform(mixed $value, array &$adjustments): array
    {
        if (! is_array($value)) {
            throw new InvalidArgumentException('platform must be a JSON object, e.g. {"php": "8.4.0"}.');
        }

        if ($value === []) {
            return [];
        }

        if (array_is_list($value)) {
            throw new InvalidArgumentException('platform must be a JSON object, not a list.');
        }

        $normalized = [];
        foreach ($value as $name => $version) {
            if (! is_string($name) || trim($name) === '') {
                throw new InvalidArgumentException('platform keys must be non-empty strings (e.g. php, ext-json).');
            }

            if (is_int($version) || is_float($version)) {
                $normalized[$name] = (string) $version;
                $adjustments[] = sprintf('Coerced platform["%s"] to string "%s".', $name, $normalized[$name]);

                continue;
            }

            if (! is_string($version)) {
                throw new InvalidArgumentException(sprintf(
                    'platform["%s"] must be a version string.',
                    $name,
                ));
            }

            $normalized[$name] = trim($version);
        }

        return $normalized;
    }

    private function normalizePreferredInstall(mixed $value): string
    {
        if (! is_string($value)) {
            throw new InvalidArgumentException('preferred-install must be dist or source.');
        }

        $value = strtolower(trim($value));
        if (! in_array($value, ['dist', 'source'], true)) {
            throw new InvalidArgumentException('preferred-install must be dist or source.');
        }

        return $value;
    }

    private function normalizeDiscardChanges(mixed $value): bool|string
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            return match ($normalized) {
                'stash' => 'stash',
                'true', '1', 'yes', 'on' => true,
                'false', '0', 'no', 'off' => false,
                default => throw new InvalidArgumentException(
                    'discard-changes must be true, false, or stash.',
                ),
            };
        }

        throw new InvalidArgumentException('discard-changes must be true, false, or stash.');
    }

    private function repairJson(string $raw): string
    {
        $repaired = trim($raw);

        if (str_starts_with($repaired, '{') || str_starts_with($repaired, '[')) {
            $repaired = (string) preg_replace('/,\s*([}\]])/', '$1', $repaired);

            if (str_contains($repaired, "'") && ! str_contains($repaired, '"')) {
                $repaired = str_replace("'", '"', $repaired);
            }
        }

        return $repaired;
    }

    private function coerceBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return match ($value) {
                1 => true,
                0 => false,
                default => null,
            };
        }

        if (is_string($value)) {
            return match (strtolower(trim($value))) {
                'true', '1', 'yes', 'on' => true,
                'false', '0', 'no', 'off' => false,
                default => null,
            };
        }

        return null;
    }
}
