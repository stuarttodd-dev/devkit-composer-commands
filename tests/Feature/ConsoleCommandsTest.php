<?php

declare(strict_types=1);

use Devkit\ComposerCommands\DevkitApplication;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Console\Tester\CommandTester;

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
        ->and($tester->getDisplay())->toContain('devkit-composer-manager');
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

test('all section menus include a back option', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['build' => 'echo build'],
        'require' => ['psr/log' => '^3.0'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs([
        '1', 'Back', // Scripts
        '2', 'Back', // Dependencies (require)
        '3', 'Back', // Dev dependencies (require-dev)
        '4', 'Back', // Autoload
        '5', 'Back', // Autoload dev (autoload-dev)
        '6', 'Back', // Config
        '7', 'Back', // Repositories
        '8', 'Back', // Backups
        '9', 'Back', // Run a script
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Scripts')
        ->and($tester->getDisplay())->toContain('Dependencies (require)')
        ->and($tester->getDisplay())->toContain('Dev dependencies (require-dev)')
        ->and($tester->getDisplay())->toContain('Autoload')
        ->and($tester->getDisplay())->toContain('Autoload dev (autoload-dev)')
        ->and($tester->getDisplay())->toContain('Config')
        ->and($tester->getDisplay())->toContain('Repositories')
        ->and($tester->getDisplay())->toContain('Run script')
        ->and($tester->getDisplay())->toContain('Back');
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

test('manage edit script selection allows cancel', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['stu' => 'echo stu'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs([
        '1', // Scripts
        '2', // Edit script
        '2', // Cancel script selection
        '5', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Back');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['stu'])->toBe('echo stu');
});

test('manage remove script selection allows cancel', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['stu' => 'echo stu'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs([
        '1', // Scripts
        '3', // Remove script
        '2', // Cancel script selection
        '5', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Back');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['stu'])->toBe('echo stu');
});

test('manage add script re-prompts when script name already exists', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['stu' => 'echo stu'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs([
        '1', // Scripts
        '1', // Add script
        'stu', // duplicate name, should error and re-prompt
        'stu-2', // new valid name
        'echo two', // line 1
        '1', // Yes, use this line
        '', // No, do not add another line
        '5', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Script "stu" already exists.')
        ->and($tester->getDisplay())->toContain('Added script "stu-2".');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts'])->toHaveKey('stu')
        ->and($data['scripts'])->toHaveKey('stu-2');
});

test('manage edit script prefills command and confirms before save', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['stu2' => './vendor/phpstan'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs([
        '1', // Scripts
        '2', // Edit script
        '1', // stu2
        '1', // Edit line
        '1', // line 1
        './vendor/phpstan-updated', // updated command
        '1', // Yes, use this line
        '4', // Save changes
        'y', // apply preview
        '5', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Manage script lines')
        ->and($tester->getDisplay())->toContain('Updated script "stu2".');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['stu2'])->toBe('./vendor/phpstan-updated');
});

test('manage add script supports multiple lines with script references', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => [
            'phpcs' => './vendor/bin/phpcs',
            'phpmd' => './vendor/bin/phpmd',
        ],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs([
        '1', // Scripts
        '1', // Add script
        'standards:check', // name
        '@phpcs', // line 1
        '1', // Yes, use this line
        'y', // add another line
        '@phpmd', // line 2
        '1', // Yes, use this line
        '', // no more lines
        'y', // apply preview
        '5', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Add another line?')
        ->and($tester->getDisplay())->toContain('Added script "standards:check".');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['standards:check'])->toBe(['@phpcs', '@phpmd']);
});

test('manage edit script can remove a line from a multi-line script', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => [
            'standards:check' => ['@phpcs', '@phpmd', '@phpstan'],
        ],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs([
        '1', // Scripts
        '2', // Edit script
        '1', // standards:check
        '2', // Remove line
        '3', // line 3 (@phpstan)
        'y', // confirm remove
        '4', // Save changes
        'y', // apply preview
        '5', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Updated script "standards:check".');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['standards:check'])->toBe(['@phpcs', '@phpmd']);
});

test('manage script picker includes back option when a script is named Cancel', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => ['Cancel' => 'echo cancel'],
    ]);

    $app = new DevkitApplication();
    $tester = new CommandTester($app->find('manage'));
    $tester->setInputs([
        '1', // Scripts
        '2', // Edit script
        '2', // Cancel (go back)
        '5', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Back');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['scripts']['Cancel'])->toBe('echo cancel');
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
