<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ConfigOptionCatalog;

test('config option catalog lists common composer settings', function (): void {
    $catalog = new ConfigOptionCatalog();
    $options = $catalog->options();

    expect($options)->not->toBeEmpty()
        ->and($catalog->find('sort-packages'))->not->toBeNull()
        ->and($catalog->find('allow-plugins')?->suggestedDefault)->toBe('{"vendor/package": true}')
        ->and($catalog->find('unknown-key'))->toBeNull();
});

test('config option catalog excludes keys already present in composer.json', function (): void {
    $catalog = new ConfigOptionCatalog();
    $available = $catalog->availableOptions(['sort-packages', 'platform']);

    expect(array_map(static fn (\Devkit\ComposerCommands\ConfigOption $option): string => $option->key, $available))
        ->not->toContain('sort-packages')
        ->not->toContain('platform')
        ->toContain('optimize-autoloader');
});

test('config option menu labels include key and short description', function (): void {
    $option = (new ConfigOptionCatalog())->find('sort-packages');

    expect($option)->not->toBeNull()
        ->and($option->menuLabel())->toStartWith('sort-packages ·')
        ->and($option->shortDescription())->toContain('Sort package names');
});

test('config option exposes typed choices for enum and boolean settings', function (): void {
    $catalog = new ConfigOptionCatalog();

    expect($catalog->find('sort-packages')?->hasFixedChoices())->toBeTrue()
        ->and($catalog->find('sort-packages')?->selectableChoices())->toBe(['true', 'false'])
        ->and($catalog->find('discard-changes')?->selectableChoices())->toBe(['stash', 'true', 'false'])
        ->and($catalog->find('preferred-install')?->selectableChoices())->toBe(['dist', 'source'])
        ->and($catalog->find('allow-plugins')?->hasFixedChoices())->toBeFalse();
});
