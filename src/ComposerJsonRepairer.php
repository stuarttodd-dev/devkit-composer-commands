<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final class ComposerJsonRepairer
{
    /** @var list<string> */
    private const array OBJECT_KEYS = [
        'require',
        'require-dev',
        'conflict',
        'provide',
        'replace',
        'suggest',
        'config',
        'autoload',
        'autoload-dev',
        'scripts',
        'extra',
    ];

    /**
     * @param array<string, mixed> $data
     */
    public function repair(array $data): ComposerJsonRepairResult
    {
        $adjustments = [];

        $data = $this->repairTopLevelObjectSections($data, $adjustments);
        $data = $this->repairAutoloadSection($data, 'autoload', $adjustments);
        $data = $this->repairAutoloadSection($data, 'autoload-dev', $adjustments);
        $data = $this->repairExtra($data, $adjustments);
        $data = $this->repairRepositories($data, $adjustments);

        return new ComposerJsonRepairResult(
            data: $data,
            changed: $adjustments !== [],
            adjustments: $adjustments,
        );
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $adjustments
     *
     * @return array<string, mixed>
     */
    private function repairTopLevelObjectSections(array $data, array &$adjustments): array
    {
        foreach (self::OBJECT_KEYS as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            if (! is_array($value)) {
                unset($data[$key]);
                $adjustments[] = sprintf('Removed invalid "%s" section (expected object).', $key);

                continue;
            }

            if ($value === [] || array_is_list($value)) {
                unset($data[$key]);
                $adjustments[] = sprintf(
                    'Removed invalid "%s" section (empty array must be an object or omitted).',
                    $key,
                );
            }
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $adjustments
     *
     * @return array<string, mixed>
     */
    private function repairAutoloadSection(array $data, string $section, array &$adjustments): array
    {
        if (! isset($data[$section]) || ! is_array($data[$section])) {
            return $data;
        }

        $autoload = $data[$section];
        if (array_is_list($autoload)) {
            unset($data[$section]);
            $adjustments[] = sprintf('Removed invalid "%s" section (expected object).', $section);

            return $data;
        }

        foreach (['psr-4', 'psr-0'] as $mappingKey) {
            if (! isset($autoload[$mappingKey])) {
                continue;
            }

            if (! is_array($autoload[$mappingKey])) {
                continue;
            }

            if ($autoload[$mappingKey] === [] || array_is_list($autoload[$mappingKey])) {
                unset($autoload[$mappingKey]);
                $adjustments[] = sprintf(
                    'Removed invalid "%s.%s" mapping (expected object).',
                    $section,
                    $mappingKey,
                );
            }
        }

        if ($autoload === []) {
            unset($data[$section]);
            $adjustments[] = sprintf('Removed empty "%s" section.', $section);

            return $data;
        }

        $data[$section] = $autoload;

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $adjustments
     *
     * @return array<string, mixed>
     */
    private function repairExtra(array $data, array &$adjustments): array
    {
        if (! isset($data['extra']) || ! is_array($data['extra'])) {
            return $data;
        }

        $extra = $data['extra'];
        if (array_is_list($extra)) {
            unset($data['extra']);
            $adjustments[] = 'Removed invalid "extra" section (expected object).';

            return $data;
        }

        $extra = $this->normalizeDevkitExtra($extra, $adjustments);
        $data['extra'] = $extra;

        return $data;
    }

    /**
     * @param array<string, mixed> $extra
     * @param list<string>         $adjustments
     *
     * @return array<string, mixed>
     */
    private function normalizeDevkitExtra(array $extra, array &$adjustments): array
    {
        $key = 'devkit-composer-manager';
        if (! isset($extra[$key]) && isset($extra['devkit-composer-ui']) && is_array($extra['devkit-composer-ui'])) {
            $extra[$key] = $extra['devkit-composer-ui'];
            unset($extra['devkit-composer-ui']);
            $adjustments[] = 'Migrated extra.devkit-composer-ui to extra.devkit-composer-manager.';
        }

        if (! isset($extra[$key]) || ! is_array($extra[$key])) {
            return $extra;
        }

        $block = $extra[$key];
        if (isset($block['favourites']) && ! is_array($block['favourites'])) {
            $block['favourites'] = [];
            $adjustments[] = 'Reset extra.devkit-composer-manager.favourites to an empty list.';
        } elseif (isset($block['favourites']) && ! array_is_list($block['favourites'])) {
            $block['favourites'] = array_values($block['favourites']);
            $adjustments[] = 'Normalized extra.devkit-composer-manager.favourites to a list.';
        }

        $extra[$key] = $block;

        return $extra;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $adjustments
     *
     * @return array<string, mixed>
     */
    private function repairRepositories(array $data, array &$adjustments): array
    {
        if (! isset($data['repositories'])) {
            return $data;
        }

        if (! is_array($data['repositories']) || ! array_is_list($data['repositories'])) {
            unset($data['repositories']);
            $adjustments[] = 'Removed invalid "repositories" section (expected list).';

            return $data;
        }

        return $data;
    }
}
