<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

// pest()->extend(Tests\TestCase::class)->in('Feature');

expect()->extend('toBeOne', fn () => $this->toBe(1));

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

function devkitTempProjectWithInstalledPackages(array $composerData, array $packages = []): string
{
    $dir = devkitTempProject($composerData);
    $vendorDir = $dir . '/vendor/composer';
    mkdir($vendorDir, 0777, true);
    file_put_contents(
        $vendorDir . '/installed.json',
        json_encode(['packages' => $packages], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
    );

    return $dir;
}

/**
 * @return array{0: string, 1: CommandTester}
 */
function devkitManageTesterWithInstalledPackages(array $composerData, array $packages = []): array
{
    $dir = devkitTempProjectWithInstalledPackages($composerData, $packages);

    return [
        $dir,
        new Symfony\Component\Console\Tester\CommandTester(
            (new Devkit\ComposerCommands\DevkitApplication())->find('manage')
        ),
    ];
}

/**
 * @return array{0: string, 1: CommandTester}
 */
function devkitManageTester(array $composerData): array
{
    $dir = devkitTempProject($composerData);

    return [
        $dir,
        new Symfony\Component\Console\Tester\CommandTester(
            (new Devkit\ComposerCommands\DevkitApplication())->find('manage')
        ),
    ];
}

/**
 * Fake composer executable that logs argv (after the binary) to DEVKIT_COMPOSER_LOG.
 *
 * @return array{script: string, log: string}
 */
function devkitFakeComposerBin(): array
{
    $log = sys_get_temp_dir() . '/devkit-composer-log-' . uniqid('', true) . '.log';
    $script = sys_get_temp_dir() . '/devkit-fake-composer-' . uniqid('', true) . '.phar';
    file_put_contents($script, sprintf(<<<'PHP_WRAP'
    #!/usr/bin/env php
    <?php
    
    declare(strict_types=1);
    
    $log = %s;
    file_put_contents($log, json_encode(array_slice($argv, 1)) . PHP_EOL, FILE_APPEND);
    
    exit(0);
    PHP_WRAP
        , var_export($log, true)));
    chmod($script, 0755);

    return ['script' => $script, 'log' => $log];
}
