<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final class ConfigValidator
{
    /** @var list<string> */
    private const array BOOLEAN_KEYS = [
        'sort-packages',
        'optimize-autoloader',
        'classmap-authoritative',
        'apcu-autoloader',
        'prepend-autoloader',
        'platform-check',
        'prefer-stable',
    ];

    public function validate(ConfigEntry $entry): ValidationResult
    {
        $key = $this->validateKey($entry->key);
        if (! $key->valid) {
            return $key;
        }

        if (in_array($entry->key, self::BOOLEAN_KEYS, true) && ! is_bool($entry->value)) {
            return ValidationResult::fail('Expected a boolean value.');
        }

        if (
            $entry->key === 'preferred-install'
            && (! is_string($entry->value) || ! in_array($entry->value, ['dist', 'source'], true))
        ) {
            return ValidationResult::fail('preferred-install must be dist or source.');
        }

        if ($entry->key === 'discard-changes') {
            if (is_bool($entry->value)) {
                return ValidationResult::pass();
            }

            if ($entry->value === 'stash') {
                return ValidationResult::pass();
            }

            return ValidationResult::fail('discard-changes must be true, false, or stash.');
        }

        if ($entry->key === 'allow-plugins') {
            if (! is_array($entry->value)) {
                return ValidationResult::fail('Expected an object of package => bool.');
            }

            if ($entry->value !== [] && array_is_list($entry->value)) {
                return ValidationResult::fail('Expected an object of package => bool.');
            }

            foreach ($entry->value as $package => $allowed) {
                if (! is_string($package) || $package === '') {
                    return ValidationResult::fail('allow-plugins keys must be package names.');
                }

                if (! is_bool($allowed)) {
                    return ValidationResult::fail(sprintf(
                        'allow-plugins["%s"] must be true or false.',
                        $package,
                    ));
                }
            }
        }

        if ($entry->key === 'platform') {
            if (! is_array($entry->value)) {
                return ValidationResult::fail('Expected a platform object.');
            }

            if ($entry->value !== [] && array_is_list($entry->value)) {
                return ValidationResult::fail('Expected a platform object.');
            }

            foreach ($entry->value as $name => $version) {
                if (! is_string($name) || $name === '' || ! is_string($version) || $version === '') {
                    return ValidationResult::fail('platform entries must be non-empty strings.');
                }
            }
        }

        return ValidationResult::pass();
    }

    public function validateKey(string $key): ValidationResult
    {
        $key = trim($key);
        if ($key === '') {
            return ValidationResult::fail('Config key cannot be empty.');
        }

        if (preg_match('/^[a-zA-Z0-9_.-]+$/', $key) !== 1) {
            return ValidationResult::fail('Invalid config key format.');
        }

        return ValidationResult::pass();
    }
}
