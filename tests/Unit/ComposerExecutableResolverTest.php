<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ComposerExecutableResolver;

test('prefers COMPOSER_BIN when set', function (): void {
    $base = sys_get_temp_dir() . '/devkit-cer-bin-' . uniqid('', true);
    mkdir($base, 0777, true);
    $composerBin = $base . '/custom-composer';
    file_put_contents($composerBin, "#!/bin/sh\necho composer\n");
    chmod($composerBin, 0755);

    $previous = getenv('COMPOSER_BIN');
    putenv('COMPOSER_BIN=' . $composerBin);

    try {
        $resolver = new ComposerExecutableResolver($base);

        expect($resolver->commandLine(['--version']))->toBe([$composerBin, '--version']);
    } finally {
        if ($previous === false) {
            putenv('COMPOSER_BIN');
        } else {
            putenv('COMPOSER_BIN=' . $previous);
        }
    }
});

test('prefers global composer over vendor/bin/composer', function (): void {
    $base = sys_get_temp_dir() . '/devkit-cer-global-' . uniqid('', true);
    $binDir = $base . '/bin';
    $project = $base . '/project';
    mkdir($binDir, 0777, true);
    mkdir($project . '/vendor/bin', 0777, true);

    $globalComposer = $binDir . '/composer';
    file_put_contents($globalComposer, "#!/bin/sh\necho global\n");
    chmod($globalComposer, 0755);
    file_put_contents($project . '/vendor/bin/composer', "<?php\n");

    $previousPath = getenv('PATH');
    putenv('PATH=' . $binDir);
    putenv('COMPOSER_BIN');

    try {
        $resolver = new ComposerExecutableResolver($project);

        expect($resolver->commandLine(['install']))->toBe([$globalComposer, 'install']);
    } finally {
        putenv('PATH=' . ($previousPath !== false ? $previousPath : ''));
    }
});

test('falls back to vendor/bin/composer when global composer is unavailable', function (): void {
    $base = sys_get_temp_dir() . '/devkit-cer-local-' . uniqid('', true);
    mkdir($base . '/vendor/bin', 0777, true);
    $localComposer = $base . '/vendor/bin/composer';
    file_put_contents($localComposer, "<?php\n");

    $previousPath = getenv('PATH');
    putenv('PATH=/dev/null');
    putenv('COMPOSER_BIN');

    try {
        $resolver = new ComposerExecutableResolver($base);

        expect($resolver->commandLine(['diagnose']))->toBe([PHP_BINARY, $localComposer, 'diagnose']);
    } finally {
        putenv('PATH=' . ($previousPath !== false ? $previousPath : ''));
    }
});

test('uses php for composer.phar paths', function (): void {
    $base = sys_get_temp_dir() . '/devkit-cer-phar-' . uniqid('', true);
    mkdir($base, 0777, true);
    $phar = $base . '/composer.phar';
    file_put_contents($phar, '');

    $previous = getenv('COMPOSER_BIN');
    putenv('COMPOSER_BIN=' . $phar);

    try {
        $resolver = new ComposerExecutableResolver($base);

        expect($resolver->commandLine(['--version']))->toBe([PHP_BINARY, $phar, '--version']);
    } finally {
        if ($previous === false) {
            putenv('COMPOSER_BIN');
        } else {
            putenv('COMPOSER_BIN=' . $previous);
        }
    }
});
