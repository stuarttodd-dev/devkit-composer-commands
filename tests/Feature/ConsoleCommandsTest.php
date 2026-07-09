<?php

declare(strict_types=1);

use Devkit\ComposerCommands\DevkitApplication;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Console\Tester\CommandTester;

function devkitTempProject(array $composerData): string
{
    $base = sys_get_temp_dir() . '/devkit-cli-' . uniqid('', true);
    mkdir($base);
    file_put_contents(
        $base . '/composer.json',
        json_encode($composerData, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)
    );

    return $base;
}

test('list command shows scripts and filter', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => [
            'build' => 'echo build',
            'test-suite' => './vendor/bin/phpunit',
        ],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('list'));
    $tester->execute(['--dir' => $dir]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('build')
        ->and($tester->getDisplay())->toContain('test-suite');

    $tester->execute(['--dir' => $dir, '--filter' => 'test']);
    expect($tester->getDisplay())->toContain('test-suite')
        ->and($tester->getDisplay())->not->toContain('build');
});

test('run command executes known script with no-interaction', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => [
            'noop' => '@php -r "fwrite(STDERR, \"\"); exit(0);"',
        ],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('run'));
    $tester->execute(
        [
            '--dir' => $dir,
            '--no-interaction' => true,
            'name' => 'noop',
        ],
        ['interactive' => false]
    );

    expect($tester->getStatusCode())->toBe(0);
});

test('run command fails without name in no-interaction', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['a' => 'echo 1'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('run'));
    $tester->execute(
        ['--dir' => $dir, '--no-interaction' => true],
        ['interactive' => false]
    );

    expect($tester->getStatusCode())->toBe(1);
});

test('favourite list is empty then add', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['x' => 'echo 1'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('favourite'));
    $tester->execute(['--dir' => $dir, 'action' => 'list']);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('No favourites yet');

    $tester->execute(['--dir' => $dir, 'action' => 'add', 'name' => 'x']);
    expect($tester->getStatusCode())->toBe(0);

    $tester->execute(['--dir' => $dir, 'action' => 'list']);
    expect($tester->getDisplay())->toContain('x');
});

test('edit command updates script lines with no-interaction', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => [
            'x' => 'echo old',
        ],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('edit'));
    $tester->execute(
        [
            '--dir' => $dir,
            '--no-interaction' => true,
            'name' => 'x',
            '--line' => ['echo new'],
        ],
        ['interactive' => false]
    );

    expect($tester->getStatusCode())->toBe(0);

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['x'])->toBe('echo new');
});

test('add and remove script', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => [],
    ]);

    $app = new DevkitApplication();

    $tester = new CommandTester($app->find('add'));
    $tester->execute(
        [
            '--dir' => $dir,
            '--no-interaction' => true,
            '--name' => 'new-script',
            '--line' => ['echo ok'],
        ],
        ['interactive' => false]
    );
    expect($tester->getStatusCode())->toBe(0);

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['new-script'])->toBe('echo ok');

    $tester = new CommandTester($app->find('remove'));
    $tester->execute(
        [
            '--dir' => $dir,
            '--no-interaction' => true,
            '--force' => true,
            'name' => 'new-script',
        ],
        ['interactive' => false]
    );
    expect($tester->getStatusCode())->toBe(0);

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts'] ?? [])->not->toHaveKey('new-script');
});

test('guide command runs', function (): void {
    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('guide'));
    $tester->execute([]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('devkit-composer-commands');
});

test('list-commands shows CLI subcommands', function (): void {
    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('list-commands'));
    $tester->execute([]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('list-commands')
        ->and($tester->getDisplay())->toContain('favourite')
        ->and($tester->getDisplay())->toContain('manage');
});

test('manage command requires interactive terminal', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['x' => 'echo 1'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->execute(
        ['--dir' => $dir, '--no-interaction' => true],
        ['interactive' => false]
    );

    expect($tester->getStatusCode())->toBe(1)
        ->and($tester->getDisplay())->toContain('interactive terminal');
});

test('manage command exits from main menu', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['build' => 'echo build'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs(['Exit']);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('composer.json manager')
        ->and($tester->getDisplay())->toContain('Bye');
});

test('default command lists scripts when non-interactive', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['deploy' => 'echo deploy'],
    ]);
    $previous = getcwd();
    chdir($dir);

    try {
        $app = new DevkitApplication();
        $tester = new ApplicationTester($app);
        $tester->run([], ['interactive' => false]);

        expect($tester->getStatusCode())->toBe(0)
            ->and($tester->getDisplay())->toContain('deploy');
    } finally {
        if (is_string($previous) && $previous !== '') {
            chdir($previous);
        }
    }
});
