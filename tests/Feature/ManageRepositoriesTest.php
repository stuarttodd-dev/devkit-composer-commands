<?php

declare(strict_types=1);

test('manage add composer repository validates url before preview', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
    ]);

    $tester->setInputs([
        '7', // Repositories
        '1', // Add repository
        '3', // composer
        'ddd', // invalid url
        'https://packagist.org', // valid url
        'y', // confirm preview
        '3', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Needs to be a valid URL.')
        ->and($tester->getDisplay())->toContain('Repository added.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['repositories'])->toBe([
        [
            'type' => 'composer',
            'url' => 'https://packagist.org',
        ],
    ]);
});

test('manage add vcs repository validates url before preview', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
    ]);

    $tester->setInputs([
        '7', // Repositories
        '1', // Add repository
        '2', // vcs
        'ddd', // invalid url
        'https://github.com/acme/pkg.git', // valid url
        'y', // confirm preview
        '3', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Needs to be a valid URL.')
        ->and($tester->getDisplay())->toContain('Repository added.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['repositories'])->toBe([
        [
            'type' => 'vcs',
            'url' => 'https://github.com/acme/pkg.git',
        ],
    ]);
});

test('manage add path repository validates path before preview', function (): void {
    [$dir, $tester] = devkitManageTester([
        'name' => 't/t',
    ]);
    mkdir($dir . '/packages/exists', 0755, true);

    $tester->setInputs([
        '7', // Repositories
        '1', // Add repository
        '1', // path
        '   ', // blank path
        'packages/missing', // invalid path
        'packages/exists', // valid path
        'y', // confirm preview
        '3', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Repository path')
        ->and($tester->getDisplay())->toContain('Repository path cannot be empty.')
        ->and($tester->getDisplay())->toContain('Directory does not exist: packages/missing')
        ->and($tester->getDisplay())->toContain('Repository added.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['repositories'])->toBe([
        [
            'type' => 'path',
            'url' => 'packages/exists',
        ],
    ]);
});

test('manage add path repository can search filesystem for a directory', function (): void {
    $base = sys_get_temp_dir() . '/devkit-repo-manage-' . uniqid('', true);
    $dir = $base . '/app';
    $sibling = $base . '/devkit-composer-manager';
    mkdir($dir, 0777, true);
    mkdir($sibling, 0777, true);
    file_put_contents(
        $dir . '/composer.json',
        json_encode(['name' => 't/t'], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
    );
    file_put_contents(
        $sibling . '/composer.json',
        json_encode(['name' => 'devkit/ui'], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
    );

    $tester = new Symfony\Component\Console\Tester\CommandTester(
        (new Devkit\ComposerCommands\DevkitApplication())->find('manage')
    );

    $tester->setInputs([
        '7', // Repositories
        '1', // Add repository
        '1', // path
        'devkit-composer-manager', // search term
        '1', // pick ../devkit-composer-manager
        'y', // confirm preview
        '3', // Back
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Searching for "devkit-composer-manager"')
        ->and($tester->getDisplay())->toContain('../devkit-composer-manager')
        ->and($tester->getDisplay())->toContain('Repository added.');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['repositories'])->toBe([
        [
            'type' => 'path',
            'url' => '../devkit-composer-manager',
        ],
    ]);
});
