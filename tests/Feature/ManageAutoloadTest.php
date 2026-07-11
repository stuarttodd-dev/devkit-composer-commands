<?php

declare(strict_types=1);

test('manage add psr-4 mapping writes to autoload section', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'autoload' => ['psr-4' => ['App\\' => 'src/']],
    ]);
    mkdir($dir . '/tests', 0777, true);

    $tester->setInputs([
        '4', // Autoload
        '1', // Add PSR-4 mapping
        'Tests\\',
        'tests/',
        'y', // confirm preview
        '5', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('autoload')
        ->and($tester->getDisplay())->toContain('Autoload mapping added.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['autoload']['psr-4']['Tests\\'])->toBe('tests/');
});

test('manage edit autoload entry updates autoload section', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'autoload' => ['psr-4' => ['App\\' => 'src/']],
    ]);
    mkdir($dir . '/app', 0777, true);

    $tester->setInputs([
        '4', // Autoload
        '3', // Edit entry
        '1', // [psr-4] App\ → src/
        'app/',
        'y', // confirm preview
        '5', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Autoload entry updated.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['autoload']['psr-4']['App\\'])->toBe('app/');
});

test('manage remove autoload entry removes from autoload section', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'autoload' => ['psr-4' => ['App\\' => 'src/']],
    ]);

    $tester->setInputs([
        '4', // Autoload
        '4', // Remove entry
        '1', // [psr-4] App\ → src/
        'y', // confirm
        '5', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Autoload entry removed.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['autoload']['psr-4'] ?? [])->not->toHaveKey('App\\');
});

test('manage add psr-4 mapping writes to autoload-dev section', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'autoload-dev' => ['psr-4' => ['Tests\\' => 'tests/']],
    ]);
    mkdir($dir . '/tests/Fixtures', 0777, true);

    $tester->setInputs([
        '5', // Autoload dev (autoload-dev)
        '1', // Add PSR-4 mapping
        'Tests\\Fixtures\\',
        'tests/Fixtures/',
        'y', // confirm preview
        '5', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('autoload-dev')
        ->and($tester->getDisplay())->toContain('Autoload mapping added.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['autoload-dev']['psr-4']['Tests\\Fixtures\\'])->toBe('tests/Fixtures/');
});

test('manage edit autoload-dev entry updates autoload-dev section', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'autoload-dev' => ['psr-4' => ['Tests\\' => 'tests/']],
    ]);
    mkdir($dir . '/tests/Fixtures', 0777, true);

    $tester->setInputs([
        '5', // Autoload dev (autoload-dev)
        '3', // Edit entry
        '1', // [psr-4] Tests\ → tests/
        'tests/Fixtures/',
        'y', // confirm preview
        '5', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Autoload entry updated.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['autoload-dev']['psr-4']['Tests\\'])->toBe('tests/Fixtures/');
});

test('manage remove autoload-dev entry removes from autoload-dev section', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
        'autoload-dev' => ['psr-4' => ['Tests\\' => 'tests/']],
    ]);

    $tester->setInputs([
        '5', // Autoload dev (autoload-dev)
        '4', // Remove entry
        '1', // [psr-4] Tests\ → tests/
        'y', // confirm
        '5', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Autoload entry removed.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['autoload-dev']['psr-4'] ?? [])->not->toHaveKey('Tests\\');
});

test('manage edit autoload-dev shows warning when section is empty', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
    ]);

    $tester->setInputs([
        '5', // Autoload dev (autoload-dev)
        '3', // Edit entry
        '5', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('No autoload entries defined.')
        ->and($tester->getDisplay())->toContain('No autoload entries to edit.');
});

test('manage remove autoload-dev shows warning when section is empty', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
    ]);

    $tester->setInputs([
        '5', // Autoload dev (autoload-dev)
        '4', // Remove entry
        '5', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('No autoload entries defined.')
        ->and($tester->getDisplay())->toContain('No autoload entries to remove.');
});
