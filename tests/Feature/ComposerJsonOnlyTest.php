<?php

declare(strict_types=1);

test('manage always uses composer.json even when COMPOSER env points elsewhere', function (): void {
    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => [
            'test' => 'vendor/bin/pest',
        ],
        'require' => [
            'devkit/composer-link' => '*',
        ],
    ]);
    file_put_contents(
        $dir . '/composer.local.json',
        json_encode([
            'name' => 't/t',
            'require' => [
                'monolog/monolog' => '^3.0',
            ],
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
    );

    $previous = getenv('COMPOSER');
    putenv('COMPOSER=composer.local.json');

    try {
        $tester = new Symfony\Component\Console\Tester\CommandTester(
            (new Devkit\ComposerCommands\DevkitApplication())->find('manage')
        );
        $tester->setInputs([
            '1', // Scripts
            '5', // Back
            '2', // Dependencies
            '3', // Back
            '10', // Exit
        ]);
        $tester->execute(['--dir' => $dir], ['interactive' => true]);

        expect($tester->getStatusCode())->toBe(0)
            ->and($tester->getDisplay())->toContain('test')
            ->and($tester->getDisplay())->toContain('devkit/composer-link')
            ->and($tester->getDisplay())->not->toContain('composer.local.json')
            ->and($tester->getDisplay())->not->toContain('monolog/monolog');
    } finally {
        if ($previous === false) {
            putenv('COMPOSER');
        } else {
            putenv('COMPOSER=' . $previous);
        }
    }
});

test('composer cli ignores COMPOSER env when running require', function (): void {
    ['script' => $composerBin, 'log' => $composerLog] = devkitFakeComposerBin();
    putenv('COMPOSER_BIN=' . $composerBin);
    putenv('COMPOSER=composer.local.json');

    $dir = devkitTempProject(['name' => 't/t']);
    file_put_contents(
        $dir . '/composer.local.json',
        json_encode(['name' => 't/t', 'require' => []], JSON_THROW_ON_ERROR),
    );

    try {
        (new Devkit\ComposerCommands\ComposerCli($dir))->require('symfony/console', '^7.0');

        $invocation = json_decode(
            trim((string) file_get_contents($composerLog)),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        expect($invocation)->toContain('require')
            ->and($invocation)->toContain('symfony/console:^7.0');
    } finally {
        putenv('COMPOSER_BIN');
        putenv('COMPOSER');
        if (is_file($composerBin)) {
            unlink($composerBin);
        }

        if (is_file($composerLog)) {
            unlink($composerLog);
        }
    }
});

test('script runner uses composer.json when COMPOSER env points elsewhere', function (): void {
    putenv('COMPOSER=composer.local.json');

    $dir = devkitTempProject([
        'name' => 't/t',
        'scripts' => [
            'output-name' => 'echo devkit-composer-json-script',
        ],
    ]);
    file_put_contents(
        $dir . '/composer.local.json',
        json_encode(['name' => 't/t'], JSON_THROW_ON_ERROR),
    );

    try {
        $exit = (new Devkit\ComposerCommands\ScriptRunner($dir))->runScript('output-name');

        expect($exit)->toBe(0);
    } finally {
        putenv('COMPOSER');
    }
});
