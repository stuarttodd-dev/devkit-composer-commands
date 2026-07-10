<?php

declare(strict_types=1);

use Devkit\ComposerCommands\AutoloadEditor;
use Devkit\ComposerCommands\AutoloadEntry;
use Devkit\ComposerCommands\AutoloadValidator;
use Devkit\ComposerCommands\ConfigEntry;
use Devkit\ComposerCommands\ConfigValidator;
use Devkit\ComposerCommands\RepositoryEntry;
use Devkit\ComposerCommands\RepositoryValidator;

test('repository validator accepts vcs and composer urls and rejects bad paths', function (): void {
    $validator = new RepositoryValidator();
    $root = sys_get_temp_dir() . '/repo-val-' . uniqid('', true);
    mkdir($root . '/packages/exists', 0755, true);

    expect($validator->validate('vcs', 'https://github.com/acme/pkg.git')->valid)->toBeTrue()
        ->and($validator->validate('vcs', 'git@github.com:acme/pkg.git')->valid)->toBeTrue()
        ->and($validator->validate('composer', 'https://packagist.org')->valid)->toBeTrue()
        ->and($validator->validate('vcs', 'ddd')->message)->toBe('Needs to be a valid URL.')
        ->and($validator->validate('composer', 'ddd')->message)->toBe('Needs to be a valid URL.')
        ->and($validator->validate('path', 'https://example.com/pkg', $root)->valid)->toBeFalse()
        ->and($validator->validate('path', 'https://example.com/pkg', $root)->message)
            ->toBe('Path must be a local directory, not an http(s) URL.')
        ->and($validator->validate('path', 'packages/missing', $root)->message)
            ->toBe('Directory does not exist: packages/missing')
        ->and($validator->validate('path', 'packages/exists', $root)->valid)->toBeTrue();

    $sibling = dirname($root) . '/sibling-pkg';
    mkdir($sibling, 0755, true);
    expect($validator->validate('path', '../sibling-pkg', $root)->valid)->toBeTrue();

    expect($validator->validateEntry(new RepositoryEntry(0, 'vcs', 'not-a-url'))->valid)->toBeFalse();
});

test('repository validator reports malformed repository structures', function (): void {
    $validator = new RepositoryValidator();

    expect($validator->structureIssues([
        'repositories' => [
            ['type' => 'path'],
            'broken',
        ],
    ]))->toHaveCount(2);
});

test('autoload validator checks psr-4 namespace and existing paths', function (): void {
    $validator = new AutoloadValidator();
    $root = sys_get_temp_dir() . '/autoload-val-' . uniqid('', true);
    mkdir($root . '/src', 0755, true);

    $valid = new AutoloadEntry(AutoloadEditor::SECTION_AUTOLOAD, 'psr-4', 'App\\', 'src/');
    $missing = new AutoloadEntry(AutoloadEditor::SECTION_AUTOLOAD, 'psr-4', 'App\\', 'missing/');
    $badNs = new AutoloadEntry(AutoloadEditor::SECTION_AUTOLOAD, 'psr-4', '123\\', 'src/');

    expect($validator->validate($valid, $root)->valid)->toBeTrue()
        ->and($validator->validate($missing, $root)->valid)->toBeFalse()
        ->and($validator->validate($badNs, $root)->valid)->toBeFalse();
});

test('config validator enforces boolean and allow-plugins shape', function (): void {
    $validator = new ConfigValidator();

    expect($validator->validateKey('sort-packages')->valid)->toBeTrue()
        ->and($validator->validateKey('bad key')->valid)->toBeFalse()
        ->and($validator->validate(new ConfigEntry('sort-packages', true))->valid)->toBeTrue()
        ->and($validator->validate(new ConfigEntry('sort-packages', 'yes'))->valid)->toBeFalse()
        ->and($validator->validate(new ConfigEntry('allow-plugins', ['vendor/pkg' => true]))->valid)->toBeTrue()
        ->and($validator->validate(new ConfigEntry('allow-plugins', true))->valid)->toBeFalse()
        ->and($validator->validate(new ConfigEntry('discard-changes', 'stash'))->valid)->toBeTrue()
        ->and($validator->validate(new ConfigEntry('discard-changes', true))->valid)->toBeTrue()
        ->and($validator->validate(new ConfigEntry('preferred-install', 'dist'))->valid)->toBeTrue();
});
