<?php

declare(strict_types=1);

use Devkit\ComposerCommands\AutoloadEditor;
use Devkit\ComposerCommands\ConfigEditor;

test('autoload editor lists and mutates psr-4 and classmap', function (): void {
    $editor = new AutoloadEditor();
    $data = [
        'autoload' => [
            'psr-4' => ['App\\' => 'src/'],
            'classmap' => ['legacy/'],
        ],
    ];

    $entries = $editor->entries($data);
    expect($entries)->toHaveCount(2);

    $data = $editor->addPsr4($data, 'Tests\\', 'tests/');
    expect($data['autoload']['psr-4']['Tests\\'])->toBe('tests/');
    $appEntry = null;
    foreach ($editor->entries($data) as $entry) {
        if ($entry->type === 'psr-4' && $entry->key === 'App\\') {
            $appEntry = $entry;
            break;
        }
    }

    expect($appEntry)->not->toBeNull()
        ->and($appEntry->section)->toBe(AutoloadEditor::SECTION_AUTOLOAD);

    $data = $editor->updateEntry($data, $appEntry, 'app/');
    expect($data['autoload']['psr-4']['App\\'])->toBe('app/');

    $data = $editor->removeEntry($data, $appEntry);
    expect($data['autoload']['psr-4'] ?? [])->not->toHaveKey('App\\');
});

test('autoload editor supports autoload-dev section', function (): void {
    $editor = new AutoloadEditor();
    $data = [
        'autoload-dev' => [
            'psr-4' => ['Tests\\' => 'tests/'],
        ],
    ];

    expect($editor->entries($data, AutoloadEditor::SECTION_AUTOLOAD_DEV))->toHaveCount(1);

    $data = $editor->addPsr4(
        $data,
        'Tests\\Fixtures\\',
        'tests/Fixtures/',
        AutoloadEditor::SECTION_AUTOLOAD_DEV
    );

    expect($data['autoload-dev']['psr-4']['Tests\\Fixtures\\'])->toBe('tests/Fixtures/');
});

test('config editor lists parses and mutates values', function (): void {
    $editor = new ConfigEditor();
    $data = ['config' => ['sort-packages' => true, 'optimize-autoloader' => true]];

    expect($editor->entries($data))->toHaveCount(2);
    expect($editor->parseValue('true'))->toBeTrue()
        ->and($editor->parseValue('{"a":1}'))->toBe(['a' => 1]);

    $data = $editor->set($data, 'platform', ['php' => '8.4']);
    expect($data['config']['platform'])->toBe(['php' => '8.4']);

    $data = $editor->remove($data, 'sort-packages');
    expect($data['config'])->not->toHaveKey('sort-packages');
});

test('config editor rejects invalid keys on set', function (): void {
    $editor = new ConfigEditor();

    expect(fn (): array => $editor->set([], 'bad key', true))
        ->toThrow(InvalidArgumentException::class);
});
