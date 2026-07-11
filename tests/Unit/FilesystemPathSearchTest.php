<?php

declare(strict_types=1);

use Devkit\ComposerCommands\FilesystemPathSearch;
use Devkit\ComposerCommands\ProjectPathResolver;

test('filesystem path search finds sibling directories by name', function (): void {
    $base = sys_get_temp_dir() . '/devkit-fs-search-' . uniqid('', true);
    $project = $base . '/app';
    $sibling = $base . '/devkit-composer-manager';
    mkdir($project, 0777, true);
    mkdir($sibling, 0777, true);
    file_put_contents($project . '/composer.json', json_encode(['name' => 'app/app']));
    file_put_contents($sibling . '/composer.json', json_encode(['name' => 'devkit/ui']));

    $matches = (new FilesystemPathSearch())->search($project, 'devkit');

    expect($matches)->not->toBeEmpty();

    $paths = array_map(static fn (\Devkit\ComposerCommands\FilesystemPathMatch $match): string => $match->relativePath, $matches);
    expect($paths)->toContain('../devkit-composer-manager')
        ->and($matches[0]->hasComposerJson)->toBeTrue();
});

test('filesystem path search skips vendor and prioritises composer.json directories', function (): void {
    $base = sys_get_temp_dir() . '/devkit-fs-search-' . uniqid('', true);
    $project = $base . '/app';
    mkdir($project . '/packages/devkit-local', 0777, true);
    mkdir($project . '/vendor/devkit-hidden', 0777, true);
    file_put_contents($project . '/packages/devkit-local/composer.json', json_encode(['name' => 'local/local']));

    $matches = (new FilesystemPathSearch())->search($project, 'devkit');

    $paths = array_map(static fn (\Devkit\ComposerCommands\FilesystemPathMatch $match): string => $match->relativePath, $matches);
    expect($paths)->toContain('packages/devkit-local')
        ->and($paths)->not->toContain('vendor/devkit-hidden');
});

test('filesystem path search detects path-like input', function (): void {
    expect(FilesystemPathSearch::looksLikePathInput('../my-package'))->toBeTrue()
        ->and(FilesystemPathSearch::looksLikePathInput('/tmp/pkg'))->toBeTrue()
        ->and(FilesystemPathSearch::looksLikePathInput('packages/foo'))->toBeTrue()
        ->and(FilesystemPathSearch::looksLikePathInput('devkit'))->toBeFalse();
});

test('project path resolver builds relative paths for composer repositories', function (): void {
    $base = sys_get_temp_dir() . '/devkit-rel-path-' . uniqid('', true);
    $project = $base . '/app';
    $sibling = $base . '/devkit-composer-manager';
    mkdir($project, 0777, true);
    mkdir($sibling, 0777, true);
    mkdir($project . '/packages/foo', 0777, true);

    $resolver = new ProjectPathResolver();

    expect($resolver->relativePath($project, $sibling))->toBe('../devkit-composer-manager')
        ->and($resolver->relativePath($project, $project . '/packages/foo'))->toBe('packages/foo');
});
