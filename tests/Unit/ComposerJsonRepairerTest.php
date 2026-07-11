<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ComposerJsonRepairer;
use Devkit\ComposerCommands\ComposerJsonStore;

test('repairer removes list-shaped object sections such as config', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'name' => 't/t',
        'require' => ['php' => '^8.4'],
        'config' => [],
        'scripts' => [],
    ]);

    expect($result->changed)->toBeTrue()
        ->and($result->data)->not->toHaveKey('config')
        ->and($result->data)->not->toHaveKey('scripts')
        ->and($result->data['require'])->toBe(['php' => '^8.4'])
        ->and($result->adjustments)->not->toBeEmpty();
});

test('repairer keeps associative object sections', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'config' => ['sort-packages' => true],
        'scripts' => ['test' => 'phpunit'],
    ]);

    expect($result->changed)->toBeFalse()
        ->and($result->data['config'])->toBe(['sort-packages' => true])
        ->and($result->data['scripts'])->toBe(['test' => 'phpunit']);
});

test('repairer fixes invalid autoload psr-4 mappings', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'autoload' => [
            'psr-4' => [],
            'classmap' => ['src/'],
        ],
    ]);

    expect($result->changed)->toBeTrue()
        ->and($result->data['autoload'])->toBe(['classmap' => ['src/']]);
});

test('repairer removes non-array object sections', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'config' => 'invalid',
        'require' => ['php' => '^8.4'],
    ]);

    expect($result->changed)->toBeTrue()
        ->and($result->data)->not->toHaveKey('config')
        ->and($result->adjustments)->toContain('Removed invalid "config" section (expected object).');
});

test('repairer removes list-shaped require-dev and suggest sections', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'require-dev' => [],
        'suggest' => ['pkg/a'],
    ]);

    expect($result->changed)->toBeTrue()
        ->and($result->data)->not->toHaveKey('require-dev')
        ->and($result->data)->not->toHaveKey('suggest');
});

test('repairer removes invalid repositories section', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'repositories' => ['type' => 'path', 'url' => '../pkg'],
    ]);

    expect($result->changed)->toBeTrue()
        ->and($result->data)->not->toHaveKey('repositories')
        ->and($result->adjustments)->toContain('Removed invalid "repositories" section (expected list).');
});

test('repairer keeps valid repositories list', function (): void {
    $repairer = new ComposerJsonRepairer();

    $repositories = [
        ['type' => 'path', 'url' => '../pkg'],
    ];

    $result = $repairer->repair(['repositories' => $repositories]);

    expect($result->changed)->toBeFalse()
        ->and($result->data['repositories'])->toBe($repositories);
});

test('repairer migrates legacy devkit-composer-ui favourites extra section', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'extra' => [
            'devkit-composer-ui' => [
                'favourites' => ['tests'],
            ],
        ],
    ]);

    expect($result->changed)->toBeTrue()
        ->and($result->data['extra']['devkit-composer-manager']['favourites'])->toBe(['tests'])
        ->and($result->data['extra'])->not->toHaveKey('devkit-composer-ui');
});

test('repairer normalizes devkit favourites extra section', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'extra' => [
            'devkit-composer-manager' => [
                'favourites' => ['b' => 'build', 'a' => 'test'],
            ],
        ],
    ]);

    expect($result->changed)->toBeTrue()
        ->and($result->data['extra']['devkit-composer-manager']['favourites'])->toBe(['build', 'test']);
});

test('repairer resets invalid devkit favourites extra section', function (): void {
    $repairer = new ComposerJsonRepairer();

    $result = $repairer->repair([
        'extra' => [
            'devkit-composer-manager' => [
                'favourites' => 'nope',
            ],
        ],
    ]);

    expect($result->changed)->toBeTrue()
        ->and($result->data['extra']['devkit-composer-manager']['favourites'])->toBe([]);
});

test('load validates composer json on read and persists repairs', function (): void {
    $base = sys_get_temp_dir() . '/devkit-schema-' . uniqid('', true);
    mkdir($base, 0755, true);
    $path = $base . '/composer.json';
    file_put_contents($path, json_encode([
        'name' => 't/t',
        'require' => ['php' => '^8.4'],
        'config' => [],
    ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

    $store = new ComposerJsonStore($path);
    $result = $store->load();

    expect($result->changed)->toBeTrue()
        ->and($result->data)->not->toHaveKey('config')
        ->and($store->read())->not->toHaveKey('config')
        ->and(is_file($base . '/composer.json.bak'))->toBeTrue();

    $onDisk = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    expect($onDisk)->not->toHaveKey('config');
});

test('boot runs composer validate after repairs', function (): void {
    $base = sys_get_temp_dir() . '/devkit-boot-valid-' . uniqid('', true);
    mkdir($base, 0755, true);
    $path = $base . '/composer.json';
    file_put_contents($path, json_encode([
        'name' => 't/t',
        'require' => ['php' => '^8.4'],
        'config' => [],
    ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

    $store = new ComposerJsonStore($path);
    $result = $store->boot();

    expect($result->changed)->toBeTrue()
        ->and($store->read())->not->toHaveKey('config');
});

test('boot throws when composer json is still invalid after repairs', function (): void {
    $base = sys_get_temp_dir() . '/devkit-boot-invalid-' . uniqid('', true);
    mkdir($base, 0755, true);
    $path = $base . '/composer.json';
    file_put_contents($path, json_encode([
        'name' => 't/t',
        'autoload' => ['psr-4' => ['App\\' => 'src/']],
        'config' => ['platform' => ['php' => 'not-a-version']],
    ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

    $store = new ComposerJsonStore($path);

    expect(fn (): Devkit\ComposerCommands\ComposerJsonRepairResult => $store->boot())
        ->toThrow(Devkit\ComposerCommands\ComposerJsonValidationException::class);
});

test('load does not rewrite valid composer json', function (): void {
    $base = sys_get_temp_dir() . '/devkit-schema-valid-' . uniqid('', true);
    mkdir($base, 0755, true);
    $path = $base . '/composer.json';
    $original = json_encode([
        'name' => 't/t',
        'require' => ['php' => '^8.4'],
        'config' => ['sort-packages' => true],
    ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
    file_put_contents($path, $original);

    $store = new ComposerJsonStore($path);

    expect($store->load()->changed)->toBeFalse()
        ->and(file_get_contents($path))->toBe($original);
});
