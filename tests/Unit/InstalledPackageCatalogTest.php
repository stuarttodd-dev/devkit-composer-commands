<?php

declare(strict_types=1);

use Devkit\ComposerCommands\InstalledPackageCatalog;

test('installed package catalog reads packages from vendor/composer/installed.json', function (): void {
    $dir = devkitTempProjectWithInstalledPackages(
        ['name' => 't/t'],
        packages: [
            ['name' => 'symfony/console', 'type' => 'library', 'version' => 'v7.0.0'],
            ['name' => 'devkit/composer-link', 'type' => 'composer-plugin', 'version' => '1.0.0'],
            ['name' => 'phpunit/phpunit', 'type' => 'library', 'version' => '11.0.0'],
        ],
    );

    $packages = (new InstalledPackageCatalog($dir))->packages();

    expect($packages)->toHaveCount(3)
        ->and($packages[0]->name)->toBe('devkit/composer-link')
        ->and($packages[0]->isPlugin())->toBeTrue()
        ->and($packages[1]->name)->toBe('phpunit/phpunit')
        ->and($packages[2]->name)->toBe('symfony/console');
});

test('installed package catalog falls back to composer.lock', function (): void {
    $dir = devkitTempProject(['name' => 't/t']);
    file_put_contents(
        $dir . '/composer.lock',
        json_encode([
            'packages' => [
                ['name' => 'devkit/composer-link', 'type' => 'composer-plugin', 'version' => '1.0.0'],
            ],
            'packages-dev' => [],
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
    );

    expect((new InstalledPackageCatalog($dir))->packages())->toHaveCount(1)
        ->and((new InstalledPackageCatalog($dir))->packages()[0]->name)->toBe('devkit/composer-link');
});

test('installed package catalog returns empty list when no install metadata exists', function (): void {
    $dir = devkitTempProject(['name' => 't/t']);

    expect((new InstalledPackageCatalog($dir))->packages())->toBe([]);
});
