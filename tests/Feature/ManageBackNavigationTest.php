<?php

declare(strict_types=1);

test('scripts section menu returns to main menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'scripts' => ['build' => 'echo build'],
    ]);
    $tester->setInputs(['1', 'Back', '10']);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Scripts')
        ->and($tester->getDisplay())->toContain('composer.json manager');
});

test('scripts edit line manager returns to scripts menu via back without saving', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'scripts' => ['deploy' => 'echo deploy'],
    ]);
    $tester->setInputs([
        '1', // Scripts
        '2', // Edit script
        '1', // deploy
        '5', // Back from line manager
        '5', // Back from scripts section
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Edit line')
        ->and($tester->getDisplay())->toContain('Save changes');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['deploy'])->toBe('echo deploy');
});

test('scripts add line confirmation returns to scripts menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'scripts' => [],
    ]);
    $tester->setInputs([
        '1', // Scripts
        '1', // Add script
        'qa-check', // name
        'echo qa', // line draft
        '3', // Back from line confirmation
        '5', // Back from scripts section
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Yes, use this line')
        ->and($tester->getDisplay())->toContain('No, edit again');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts'] ?? [])->not->toHaveKey('qa-check');
});

test('dependencies remove package picker returns to section menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'require' => ['psr/log' => '^3.0'],
    ]);
    $tester->setInputs([
        '2', // Dependencies (require)
        '2', // Remove package
        '2', // Back from package picker
        '3', // Back from dependencies section
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('psr/log')
        ->and($tester->getDisplay())->toContain('Back');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['require'])->toHaveKey('psr/log');
});

test('dev dependencies section menu returns to main menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'require-dev' => ['phpunit/phpunit' => '^11.0'],
    ]);
    $tester->setInputs(['3', 'Back', '10']);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Dev dependencies (require-dev)')
        ->and($tester->getDisplay())->toContain('composer.json manager');
});

test('autoload add path type menu returns to section menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'autoload' => ['psr-4' => ['App\\' => 'src/']],
    ]);
    $tester->setInputs([
        '4', // Autoload
        '2', // Add classmap / files path
        '4', // Back from list type picker
        '5', // Back from autoload section
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('classmap')
        ->and($tester->getDisplay())->toContain('exclude-from-classmap');
});

test('autoload edit entry picker returns to section menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'autoload' => ['psr-4' => ['App\\' => 'src/']],
    ]);
    $tester->setInputs([
        '4', // Autoload
        '3', // Edit entry
        '2', // Back from entry picker
        '5', // Back from autoload section
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('[psr-4]')
        ->and($tester->getDisplay())->toContain('App\\');
});

test('config remove key picker returns to section menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'config' => ['sort-packages' => true],
    ]);
    $tester->setInputs([
        '6', // Config
        '3', // Remove config key
        '2', // Back from key picker
        '4', // Back from config section
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('sort-packages');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['config']['sort-packages'])->toBeTrue();
});

test('repositories add type menu returns to section menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'repositories' => [],
    ]);
    $tester->setInputs([
        '7', // Repositories
        '1', // Add repository
        '4', // Back from repository type picker
        '3', // Back from repositories section
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('path')
        ->and($tester->getDisplay())->toContain('vcs')
        ->and($tester->getDisplay())->toContain('composer');
});

test('repositories remove picker returns to section menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'repositories' => [
            ['type' => 'path', 'url' => '../local-package'],
        ],
    ]);
    $tester->setInputs([
        '7', // Repositories
        '2', // Remove repository
        '2', // Back from repository picker
        '3', // Back from repositories section
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('path → ../local-package');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['repositories'])->toHaveCount(1);
});

test('run script picker returns to main menu via back', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'scripts' => ['deploy' => 'echo deploy'],
    ]);
    $tester->setInputs([
        '9', // Run a script
        '2', // Back from script picker
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('deploy')
        ->and($tester->getDisplay())->not->toContain('Running deploy');
});
