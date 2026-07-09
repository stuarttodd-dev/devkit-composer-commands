<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final class DependencyCatalog
{
    /**
     * @param array<string, mixed> $composerData
     *
     * @return list<DependencyDefinition>
     */
    public function requirePackages(array $composerData): array
    {
        $section = $composerData['require'] ?? [];
        if (! is_array($section)) {
            return [];
        }

        return $this->fromSection($section);
    }

    /**
     * @param array<string, mixed> $composerData
     *
     * @return list<DependencyDefinition>
     */
    public function requireDevPackages(array $composerData): array
    {
        $section = $composerData['require-dev'] ?? [];
        if (! is_array($section)) {
            return [];
        }

        return $this->fromSection($section);
    }

    /**
     * @param array<mixed, mixed> $section
     *
     * @return list<DependencyDefinition>
     */
    private function fromSection(array $section): array
    {
        $out = [];
        foreach ($section as $name => $constraint) {
            if (! is_string($name)) {
                continue;
            }

            if ($name === 'php') {
                continue;
            }

            if (str_starts_with($name, 'ext-')) {
                continue;
            }

            if (! is_string($constraint)) {
                continue;
            }

            $out[] = new DependencyDefinition($name, $constraint);
        }

        usort(
            $out,
            static fn (DependencyDefinition $a, DependencyDefinition $b): int => strcasecmp($a->name, $b->name)
        );

        return $out;
    }
}
