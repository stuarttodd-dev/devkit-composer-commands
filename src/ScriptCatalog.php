<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final class ScriptCatalog
{
    /**
     * @param array<string, mixed> $composerData full composer.json decoded
     *
     * @return list<ScriptDefinition>
     */
    public function fromComposerData(array $composerData): array
    {
        $scripts = $composerData['scripts'] ?? [];
        if (! is_array($scripts)) {
            return [];
        }

        $out = [];
        foreach ($scripts as $name => $value) {
            if (! is_string($name)) {
                continue;
            }

            $lines = $this->normaliseValue($value);
            if ($lines === []) {
                continue;
            }

            $out[] = new ScriptDefinition($name, $lines);
        }

        usort($out, static fn (ScriptDefinition $a, ScriptDefinition $b): int => strcasecmp($a->name, $b->name));

        return $out;
    }

    /**
     * @return list<string>
     */
    private function normaliseValue(mixed $value): array
    {
        if (is_string($value)) {
            return [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        $lines = [];
        foreach ($value as $line) {
            if (is_string($line)) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * Composer script names: letters, digits, underscore, hyphen, colon, dot (aligned with common usage).
     */
    public static function isValidScriptName(string $name): bool
    {
        if ($name === '') {
            return false;
        }

        return (bool) preg_match('/^[a-zA-Z0-9_.:-]+$/', $name);
    }

    /**
     * @param list<ScriptDefinition> $scripts
     */
    public static function findByName(array $scripts, string $name): ?ScriptDefinition
    {
        foreach ($scripts as $script) {
            if ($script->name === $name) {
                return $script;
            }
        }

        return null;
    }
}
