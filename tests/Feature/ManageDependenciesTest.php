<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ComposerCli;
use Devkit\ComposerCommands\ComposerJsonStore;
use Devkit\ComposerCommands\DevkitApplication;
use Devkit\ComposerCommands\Interactive\InteractiveManager;
use Devkit\ComposerCommands\Interactive\PromptBridge;
use Devkit\ComposerCommands\Interactive\TerminalUi;
use Devkit\ComposerCommands\PackagistSearch;
use Devkit\ComposerCommands\ScriptRunner;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Tester\CommandTester;

test('manage remove package shows error when require section is empty', function (): void {
    $dir = devkitTempProject(['name' => 't/t', 'require' => []]);
    $tester = new CommandTester((new DevkitApplication())->find('manage'));
    $tester->setInputs([
        '2',  // Dependencies (require)
        '2',  // Remove package
        '3',  // Back to main menu
        '10',  // Exit
    ]);
    $tester->execute(
        ['--dir' => $dir],
        ['interactive' => true]
    );

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('No packages in require to remove')
        ->and($tester->getDisplay())->toContain('Add package');
});

test('manage remove package removes selected dependency', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'require' => ['psr/log' => '^3.0'],
    ]);
    $tester = new CommandTester((new DevkitApplication())->find('manage'));
    $tester->setInputs([
        '2',  // Dependencies (require)
        '2',  // Remove package
        '1',  // psr/log
        'y',  // confirm
        '3',  // Back
        '10',  // Exit
    ]);
    $tester->execute(
        ['--dir' => $dir],
        ['interactive' => true]
    );

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Removed psr/log');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['require'] ?? [])->not->toHaveKey('psr/log');
});

test('manage add package searches packagist and lists results for keywords', function (): void {
    $searchFixture = sys_get_temp_dir() . '/packagist-search-' . uniqid('', true) . '.json';
    file_put_contents($searchFixture, json_encode([
        'results' => [
            ['name' => 'composer/composer', 'description' => 'Composer dependency manager', 'downloads' => 100, 'favers' => 10],
            ['name' => 'composer/semver', 'description' => 'Composer semver utilities', 'downloads' => 50, 'favers' => 5],
        ],
    ], JSON_THROW_ON_ERROR));

    $dir = devkitTempProject(['name' => 't/t', 'require' => []]);
    $packagist = new PackagistSearch('file://' . $searchFixture);

    $app = new Application();
    $app->add(new class ($dir, $packagist) extends Command {
        public function __construct(
            private readonly string $projectDir,
            private readonly PackagistSearch $packagist,
        ) {
            parent::__construct('manage-test');
        }

        protected function execute(InputInterface $input, OutputInterface $output): int
        {
            $io = new SymfonyStyle($input, $output);
            $ui = new TerminalUi($io, $output);
            $prompts = new PromptBridge($ui);
            $store = new ComposerJsonStore($this->projectDir . '/composer.json');
            $manager = new InteractiveManager(
                $ui,
                $prompts,
                $store,
                $this->projectDir,
                new ScriptRunner($this->projectDir),
                new ComposerCli($this->projectDir),
                null,
                packagist: $this->packagist,
            );

            return $manager->run();
        }
    });

    $tester = new CommandTester($app->find('manage-test'));
    $tester->setInputs([
        '2', // Dependencies (require)
        '1', // Add package
        'composer', // keyword search
        'Exit results', // leave package selection
        '3', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute([], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Searching Packagist for "composer"')
        ->and($tester->getDisplay())->toContain('composer/composer')
        ->and($tester->getDisplay())->toContain('Page 1 of 1')
        ->and($tester->getDisplay())->toContain('Installs')
        ->and($tester->getDisplay())->toContain('Stars')
        ->and($tester->getDisplay())->toContain('Exit results')
        ->and($tester->getDisplay())->toContain('Search again')
        ->and($tester->getDisplay())->toContain('https://packagist.org/packages/composer%2Fcomposer');

    unlink($searchFixture);
});

test('manage add package can paginate through packagist search results', function (): void {
    $fixtureDir = sys_get_temp_dir() . '/packagist-search-pages-' . uniqid('', true);
    mkdir($fixtureDir);

    file_put_contents($fixtureDir . '/search-1.json', json_encode([
        'results' => [
            ['name' => 'composer/composer', 'description' => 'Composer dependency manager', 'downloads' => 100, 'favers' => 10],
            ['name' => 'composer/semver', 'description' => 'Composer semver utilities', 'downloads' => 50, 'favers' => 5],
        ],
        'total' => 4,
        'next' => 'https://packagist.org/search.json?q=composer&page=2',
    ], JSON_THROW_ON_ERROR));

    file_put_contents($fixtureDir . '/search-2.json', json_encode([
        'results' => [
            ['name' => 'composer/pcre', 'description' => 'PCRE utilities', 'downloads' => 10, 'favers' => 1],
            ['name' => 'composer/installers', 'description' => 'Composer installers', 'downloads' => 5, 'favers' => 1],
        ],
        'total' => 4,
    ], JSON_THROW_ON_ERROR));

    $dir = devkitTempProject(['name' => 't/t', 'require' => []]);
    $packagist = new PackagistSearch('file://' . $fixtureDir . '/search-{page}.json');

    $app = new Application();
    $app->add(new class ($dir, $packagist) extends Command {
        public function __construct(
            private readonly string $projectDir,
            private readonly PackagistSearch $packagist,
        ) {
            parent::__construct('manage-test');
        }

        protected function execute(InputInterface $input, OutputInterface $output): int
        {
            $io = new SymfonyStyle($input, $output);
            $ui = new TerminalUi($io, $output);
            $prompts = new PromptBridge($ui);
            $store = new ComposerJsonStore($this->projectDir . '/composer.json');
            $manager = new InteractiveManager(
                $ui,
                $prompts,
                $store,
                $this->projectDir,
                new ScriptRunner($this->projectDir),
                new ComposerCli($this->projectDir),
                null,
                packagist: $this->packagist,
            );

            return $manager->run();
        }
    });

    $tester = new CommandTester($app->find('manage-test'));
    $tester->setInputs([
        '2', // Dependencies (require)
        '1', // Add package
        'composer', // keyword search
        'Next page',
        'Previous page',
        'Exit results',
        '3', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute([], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Page 1 of 2')
        ->and($tester->getDisplay())->toContain('composer/composer')
        ->and($tester->getDisplay())->toContain('Next page')
        ->and($tester->getDisplay())->toContain('Page 2 of 2')
        ->and($tester->getDisplay())->toContain('composer/pcre')
        ->and($tester->getDisplay())->toContain('Previous page')
        ->and($tester->getDisplay())->toContain('Exit results');

    array_map(unlink(...), glob($fixtureDir . '/*'));
    rmdir($fixtureDir);
});

test('manage add package can search again from packagist results', function (): void {
    $searchFixture = sys_get_temp_dir() . '/packagist-search-again-' . uniqid('', true) . '.json';
    file_put_contents($searchFixture, json_encode([
        'results' => [
            ['name' => 'devkit/composer-link', 'description' => 'Link local packages', 'downloads' => 100, 'favers' => 10],
        ],
    ], JSON_THROW_ON_ERROR));

    $dir = devkitTempProject(['name' => 't/t', 'require' => []]);
    $packagist = new PackagistSearch('file://' . $searchFixture);

    $app = new Application();
    $app->add(new class ($dir, $packagist) extends Command {
        public function __construct(
            private readonly string $projectDir,
            private readonly PackagistSearch $packagist,
        ) {
            parent::__construct('manage-test');
        }

        protected function execute(InputInterface $input, OutputInterface $output): int
        {
            $io = new SymfonyStyle($input, $output);
            $ui = new TerminalUi($io, $output);
            $prompts = new PromptBridge($ui);
            $store = new ComposerJsonStore($this->projectDir . '/composer.json');
            $manager = new InteractiveManager(
                $ui,
                $prompts,
                $store,
                $this->projectDir,
                new ScriptRunner($this->projectDir),
                new ComposerCli($this->projectDir),
                null,
                packagist: $this->packagist,
            );

            return $manager->run();
        }
    });

    $tester = new CommandTester($app->find('manage-test'));
    $tester->setInputs([
        '2', // Dependencies (require)
        '1', // Add package
        'composer', // first keyword search
        'Search again',
        'devkit', // new keyword search
        'Exit results',
        '3', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute([], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Searching Packagist for "composer"')
        ->and($tester->getDisplay())->toContain('Searching Packagist for "devkit"')
        ->and($tester->getDisplay())->toContain('Search again');

    unlink($searchFixture);
});

test('manage remove package shows error when require-dev section is empty', function (): void {
    $dir = devkitTempProject(['name' => 't/t', 'require-dev' => []]);
    $tester = new CommandTester((new DevkitApplication())->find('manage'));
    $tester->setInputs([
        '3',  // Dev dependencies (require-dev)
        '2',  // Remove package
        '3',  // Back to main menu
        '10', // Exit
    ]);
    $tester->execute(
        ['--dir' => $dir],
        ['interactive' => true]
    );

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('No packages in require-dev to remove')
        ->and($tester->getDisplay())->toContain('Add package');
});

test('manage remove dev package removes selected dependency from require-dev', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'require-dev' => ['psr/log' => '^3.0'],
    ]);
    $tester = new CommandTester((new DevkitApplication())->find('manage'));
    $tester->setInputs([
        '3',  // Dev dependencies (require-dev)
        '2',  // Remove package
        '1',  // psr/log
        'y',  // confirm
        '3',  // Back
        '10', // Exit
    ]);
    $tester->execute(
        ['--dir' => $dir],
        ['interactive' => true]
    );

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Removed psr/log');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['require-dev'] ?? [])->not->toHaveKey('psr/log');
});

test('manage add dev package runs composer require with --dev', function (): void {
    $packageFixture = sys_get_temp_dir() . '/packagist-package-dev-' . uniqid('', true) . '.json';
    file_put_contents($packageFixture, json_encode([
        'package' => [
            'name' => 'devkit/test-pkg',
            'description' => 'Test package for require-dev flow',
            'downloads' => ['total' => 1],
            'favers' => 0,
            'versions' => [
                '1.0.0' => [
                    'version' => '1.0.0',
                    'version_normalized' => '1.0.0.0',
                    'time' => '2024-01-15T12:00:00+00:00',
                ],
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    ['script' => $composerBin, 'log' => $composerLog] = devkitFakeComposerBin();
    putenv('COMPOSER_BIN=' . $composerBin);

    $dir = devkitTempProject(['name' => 't/t', 'require-dev' => []]);
    $packagist = new PackagistSearch(null, 'file://' . $packageFixture);

    $app = new Application();
    $app->add(new class ($dir, $packagist) extends Command {
        public function __construct(
            private readonly string $projectDir,
            private readonly PackagistSearch $packagist,
        ) {
            parent::__construct('manage-test');
        }

        protected function execute(InputInterface $input, OutputInterface $output): int
        {
            $io = new SymfonyStyle($input, $output);
            $ui = new TerminalUi($io, $output);
            $prompts = new PromptBridge($ui);
            $store = new ComposerJsonStore($this->projectDir . '/composer.json');
            $manager = new InteractiveManager(
                $ui,
                $prompts,
                $store,
                $this->projectDir,
                new ScriptRunner($this->projectDir),
                new ComposerCli($this->projectDir),
                null,
                packagist: $this->packagist,
            );

            return $manager->run();
        }
    });

    $tester = new CommandTester($app->find('manage-test'));
    $tester->setInputs([
        '3', // Dev dependencies (require-dev)
        '1', // Add package
        'devkit/test-pkg',
        '1', // first listed version
        'y', // confirm preview
        '3', // Back to main menu
        '10', // Exit
    ]);
    $tester->execute([], ['interactive' => true]);

    $loggedArgs = array_values(array_filter(
        file($composerLog, FILE_IGNORE_NEW_LINES) ?: [],
        static fn (string $line): bool => trim($line) !== '',
    ));
    $invocations = array_map(
        static fn (string $line): array => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
        $loggedArgs,
    );
    $requireInvocation = null;
    foreach ($invocations as $invocation) {
        if (in_array('require', $invocation, true)) {
            $requireInvocation = $invocation;
        }
    }

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('require-dev: ^1.0.0')
        ->and($tester->getDisplay())->toContain('Added devkit/test-pkg.')
        ->and($requireInvocation)->not->toBeNull()
        ->and($requireInvocation)->toContain('require')
        ->and($requireInvocation)->toContain('--dev')
        ->and($requireInvocation)->toContain('devkit/test-pkg:^1.0.0');

    unlink($packageFixture);
    unlink($composerBin);
    if (is_file($composerLog)) {
        unlink($composerLog);
    }

    putenv('COMPOSER_BIN');
});
