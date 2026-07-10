<?php

declare(strict_types=1);

use Devkit\ComposerCommands\DevkitApplication;
use Symfony\Component\Console\Tester\CommandTester;

test('add command rejects invalid script name', function (): void {
    $dir = devkitTempProject(['name' => 't/t', 'scripts' => []]);
    $tester = new CommandTester((new DevkitApplication())->find('add'));
    $tester->execute(
        [
            '--dir' => $dir,
            '--no-interaction' => true,
            '--name' => 'bad name',
            '--line' => ['echo ok'],
        ],
        ['interactive' => false]
    );

    expect($tester->getStatusCode())->toBe(1)
        ->and($tester->getDisplay())->toContain('Script name');
});

test('add command rejects empty script lines', function (): void {
    $dir = devkitTempProject(['name' => 't/t', 'scripts' => []]);
    $tester = new CommandTester((new DevkitApplication())->find('add'));
    $tester->execute(
        [
            '--dir' => $dir,
            '--no-interaction' => true,
            '--name' => 'ok',
            '--line' => ['   '],
        ],
        ['interactive' => false]
    );

    expect($tester->getStatusCode())->toBe(1)
        ->and($tester->getDisplay())->toContain('Script lines cannot be empty');
});

test('favourite command rejects invalid action and script name', function (): void {
    $dir = devkitTempProject(['name' => 't/t', 'scripts' => ['x' => 'echo 1']]);
    $tester = new CommandTester((new DevkitApplication())->find('favourite'));

    $tester->execute(['--dir' => $dir, 'action' => 'nope', 'name' => 'x'], ['interactive' => false]);

    expect($tester->getStatusCode())->toBe(1);

    $tester->execute(['--dir' => $dir, 'action' => 'add', 'name' => 'bad name'], ['interactive' => false]);
    expect($tester->getStatusCode())->toBe(1);
});

test('list command rejects invalid regex filter', function (): void {
    $dir = devkitTempProject(['name' => 't/t', 'scripts' => ['x' => 'echo 1']]);
    $tester = new CommandTester((new DevkitApplication())->find('list'));
    $tester->execute(
        [
            '--dir' => $dir,
            '--filter' => '[invalid',
            '--regex' => true,
        ],
        ['interactive' => false]
    );

    expect($tester->getStatusCode())->toBe(1)
        ->and($tester->getDisplay())->toContain('PCRE');
});

test('edit command rejects empty script lines', function (): void {
    $dir = devkitTempProject(['name' => 't/t', 'scripts' => ['build' => 'echo ok']]);
    $tester = new CommandTester((new DevkitApplication())->find('edit'));
    $tester->execute(
        [
            '--dir' => $dir,
            '--no-interaction' => true,
            'name' => 'build',
            '--line' => ['   '],
        ],
        ['interactive' => false]
    );

    expect($tester->getStatusCode())->toBe(1)
        ->and($tester->getDisplay())->toContain('Script lines cannot be empty');
});

test('autoload editor rejects invalid psr-4 namespace on add', function (): void {
    $editor = new Devkit\ComposerCommands\AutoloadEditor();

    expect(fn (): array => $editor->addPsr4([], '123\\', 'src/'))
        ->toThrow(InvalidArgumentException::class);
});

test('repository editor rejects invalid urls on add', function (): void {
    $editor = new Devkit\ComposerCommands\RepositoryEditor();

    expect(fn (): array => $editor->add([], 'path', 'https://example.com', sys_get_temp_dir()))
        ->toThrow(InvalidArgumentException::class);
});

test('config editor rejects invalid keys and boolean type mismatch', function (): void {
    $editor = new Devkit\ComposerCommands\ConfigEditor();

    expect(fn (): array => $editor->set([], 'bad key', true))
        ->toThrow(InvalidArgumentException::class);

    expect(fn (): array => $editor->set([], 'sort-packages', 'yes'))
        ->toThrow(InvalidArgumentException::class);
});
