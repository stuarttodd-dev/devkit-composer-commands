<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final class ConfigOptionCatalog
{
    /** @var list<ConfigOption>|null */
    private static ?array $options = null;

    /**
     * @return list<ConfigOption>
     */
    public function options(): array
    {
        if (self::$options !== null) {
            return self::$options;
        }

        self::$options = [
            new ConfigOption(
                key: 'sort-packages',
                description: 'Sort package names alphabetically in require and require-dev '
                    . 'when Composer updates composer.json.',
                valueType: ConfigValueType::Boolean,
                suggestedDefault: 'true',
            ),
            new ConfigOption(
                key: 'optimize-autoloader',
                description: 'Generate an optimized PSR-0/PSR-4 class map for faster autoloading. '
                    . 'Often enabled in production apps.',
                valueType: ConfigValueType::Boolean,
                suggestedDefault: 'true',
            ),
            new ConfigOption(
                key: 'preferred-install',
                description: 'Default install method for packages. dist downloads zip archives (faster); '
                    . 'source clones from VCS.',
                valueType: ConfigValueType::Enum,
                suggestedDefault: 'dist',
                choices: ['dist', 'source'],
            ),
            new ConfigOption(
                key: 'prefer-stable',
                description: 'Prefer stable releases when a version constraint allows pre-release versions.',
                valueType: ConfigValueType::Boolean,
                suggestedDefault: 'true',
            ),
            new ConfigOption(
                key: 'allow-plugins',
                description: 'Allow or block Composer plugins by package name. '
                    . 'Required before Composer will execute a plugin.',
                valueType: ConfigValueType::JsonObject,
                suggestedDefault: '{"vendor/package": true}',
            ),
            new ConfigOption(
                key: 'platform',
                description: 'Pretend the project runs on specific PHP or extension versions '
                    . 'when resolving dependencies.',
                valueType: ConfigValueType::JsonObject,
                suggestedDefault: '{"php": "8.4.0"}',
            ),
            new ConfigOption(
                key: 'platform-check',
                description: 'When true, Composer checks that the runtime PHP and extensions '
                    . 'match the lock file platform requirements.',
                valueType: ConfigValueType::Boolean,
                suggestedDefault: 'true',
            ),
            new ConfigOption(
                key: 'classmap-authoritative',
                description: 'Treat the optimized class map as authoritative so Composer never '
                    . 'falls back to scanning PSR paths.',
                valueType: ConfigValueType::Boolean,
                suggestedDefault: 'true',
            ),
            new ConfigOption(
                key: 'apcu-autoloader',
                description: 'Cache the optimized autoloader in APCu on supported PHP setups '
                    . 'for faster repeated requests.',
                valueType: ConfigValueType::Boolean,
                suggestedDefault: 'true',
            ),
            new ConfigOption(
                key: 'prepend-autoloader',
                description: "Prepend Composer's autoloader to the stack instead of appending it.",
                valueType: ConfigValueType::Boolean,
                suggestedDefault: 'true',
            ),
            new ConfigOption(
                key: 'discard-changes',
                description: 'What Composer should do when vendor files were modified and would be overwritten.',
                valueType: ConfigValueType::Enum,
                suggestedDefault: 'stash',
                choices: ['stash', 'true', 'false'],
            ),
            new ConfigOption(
                key: 'vendor-dir',
                description: 'Directory where Composer installs packages, relative to the project root.',
                valueType: ConfigValueType::String,
                suggestedDefault: 'vendor',
            ),
            new ConfigOption(
                key: 'bin-dir',
                description: 'Directory where Composer installs executable binaries, relative to the project root.',
                valueType: ConfigValueType::String,
                suggestedDefault: 'vendor/bin',
            ),
        ];

        return self::$options;
    }

    public function find(string $key): ?ConfigOption
    {
        $key = trim($key);
        foreach ($this->options() as $option) {
            if ($option->key === $key) {
                return $option;
            }
        }

        return null;
    }

    /**
     * @param list<string> $existingKeys
     *
     * @return list<ConfigOption>
     */
    public function availableOptions(array $existingKeys): array
    {
        $existing = array_fill_keys($existingKeys, true);

        return array_values(array_filter(
            $this->options(),
            static fn (ConfigOption $option): bool => ! isset($existing[$option->key]),
        ));
    }
}
