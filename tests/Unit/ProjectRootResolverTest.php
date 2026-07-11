<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ProjectRootResolver;

test('resolves directory containing composer.json', function (): void {
    $base = sys_get_temp_dir() . '/devkit-pr-' . uniqid('', true);
    mkdir($base);
    mkdir($base . '/sub');
    file_put_contents($base . '/composer.json', '{}');

    $resolver = new ProjectRootResolver($base . '/sub');

    expect($resolver->resolve())->toBe(realpath($base));
});

test('throws when composer.json is missing', function (): void {
    $base = sys_get_temp_dir() . '/devkit-pr-miss-' . uniqid('', true);
    mkdir($base);

    $resolver = new ProjectRootResolver($base);

    $resolver->resolve();
})->throws(\RuntimeException::class);
