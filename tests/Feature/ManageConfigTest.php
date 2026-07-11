<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ConfigOptionCatalog;

function configChoiceMenuIndex(string $key, string $choice): int
{
    $option = (new ConfigOptionCatalog())->find($key);
    if (!$option instanceof \Devkit\ComposerCommands\ConfigOption) {
        throw new RuntimeException(sprintf('Config option "%s" not found in catalog.', $key));
    }

    $index = array_search($choice, $option->selectableChoices(), true);
    if ($index === false) {
        throw new RuntimeException(sprintf('Choice "%s" not found for config key "%s".', $choice, $key));
    }

    return $index + 1;
}

function configOptionMenuIndex(string $key): int
{
    $catalog = new ConfigOptionCatalog();
    $options = $catalog->availableOptions([]);

    foreach ($options as $index => $option) {
        if ($option->key === $key) {
            return $index + 1;
        }
    }

    throw new RuntimeException(sprintf('Config option "%s" not found in catalog.', $key));
}

test('manage add config key can pick a documented preset', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
    ]);

    $tester->setInputs([
        '6', // Config
        '1', // Add config key
        (string) configOptionMenuIndex('sort-packages'),
        (string) configChoiceMenuIndex('sort-packages', 'true'),
        'y', // confirm preview
        '4', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('sort-packages')
        ->and($tester->getDisplay())->toContain('Sort package names alphabetically')
        ->and($tester->getDisplay())->toContain('Custom config key')
        ->and($tester->getDisplay())->toContain('Config key "sort-packages" added.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['config']['sort-packages'])->toBeTrue();
});

test('manage add config key falls back to custom key entry', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
    ]);

    $optionsCount = count((new ConfigOptionCatalog())->availableOptions([]));

    $tester->setInputs([
        '6', // Config
        '1', // Add config key
        (string) ($optionsCount + 1), // Custom config key
        'my-custom-flag',
        'true',
        'y', // confirm preview
        '4', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Config key "my-custom-flag" added.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['config']['my-custom-flag'])->toBeTrue();
});

test('manage add config key hides presets that already exist', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'config' => ['sort-packages' => true],
    ]);

    $tester->setInputs([
        '6', // Config
        '1', // Add config key
        'Back',
        '4', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('optimize-autoloader')
        ->and($tester->getDisplay())->not->toContain('sort-packages ·');
});

test('manage add allow-plugins picks from installed packages', function (): void {
    [$dir, $tester] = devkitManageTesterWithInstalledPackages(
        ['name' => 't/t'],
        packages: [
            ['name' => 'devkit/composer-link', 'type' => 'composer-plugin', 'version' => '1.0.0'],
            ['name' => 'symfony/console', 'type' => 'library', 'version' => 'v7.0.0'],
        ],
    );

    $allowPluginsIndex = configOptionMenuIndex('allow-plugins');

    $tester->setInputs([
        '6', // Config
        '1', // Add config key
        (string) $allowPluginsIndex,
        '1', // devkit/composer-link
        '1', // true
        '4', // Done (2 packages + Custom + Done)
        'y', // confirm preview
        '4', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('devkit/composer-link')
        ->and($tester->getDisplay())->toContain('Pick one (enter # from the table above)')
        ->and($tester->getDisplay())->toContain('Config key "allow-plugins" added.')
        ->and($tester->getDisplay())->not->toContain('Value [');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['config']['allow-plugins'])->toBe(['devkit/composer-link' => true]);
});

test('manage edit allow-plugins picks from installed packages', function (): void {
    [$dir, $tester] = devkitManageTesterWithInstalledPackages(
        [
            'name' => 't/t',
            'config' => [
                'allow-plugins' => [
                    'symfony/console' => true,
                ],
            ],
        ],
        packages: [
            ['name' => 'devkit/composer-link', 'type' => 'composer-plugin', 'version' => '1.0.0'],
            ['name' => 'symfony/console', 'type' => 'library', 'version' => 'v7.0.0'],
        ],
    );

    $tester->setInputs([
        '6', // Config
        '2', // Edit config key
        '1', // allow-plugins (only entry)
        '1', // devkit/composer-link
        '1', // true
        '4', // Done
        'y', // confirm preview
        '4', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Current value:')
        ->and($tester->getDisplay())->toContain('allowed')
        ->and($tester->getDisplay())->toContain('Updated config key "allow-plugins".');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['config']['allow-plugins'])->toBe([
        'symfony/console' => true,
        'devkit/composer-link' => true,
    ]);
});

test('manage add discard-changes accepts stash from enum picker', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
    ]);

    $tester->setInputs([
        '6', // Config
        '1', // Add config key
        (string) configOptionMenuIndex('discard-changes'),
        (string) configChoiceMenuIndex('discard-changes', 'stash'),
        'y', // confirm preview
        '4', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Config key "discard-changes" added.')
        ->and($tester->getDisplay())->toContain('Pick one (enter # from the table above)')
        ->and($tester->getDisplay())->not->toContain('Value [stash]');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['config']['discard-changes'])->toBe('stash');
});
