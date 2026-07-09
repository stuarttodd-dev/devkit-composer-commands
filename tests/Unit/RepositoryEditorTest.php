<?php

declare(strict_types=1);

use Devkit\ComposerCommands\RepositoryEditor;
use Devkit\ComposerCommands\RepositoryEntry;

test('repository editor lists and mutates path and vcs repositories', function (): void {
    $editor = new RepositoryEditor();
    $data = [
        'repositories' => [
            ['type' => 'path', 'url' => '../packages/foo'],
            ['type' => 'vcs', 'url' => 'https://github.com/acme/bar'],
        ],
    ];

    $entries = $editor->entries($data);
    expect($entries)->toHaveCount(2)
        ->and($entries[0])->toBeInstanceOf(RepositoryEntry::class)
        ->and($entries[0]->type)->toBe('path');

    $data = $editor->add($data, 'composer', 'https://packagist.org');
    expect($data['repositories'])->toHaveCount(3)
        ->and($data['repositories'][2]['type'])->toBe('composer');

    $entry = $entries[1];
    $data = $editor->remove($data, $entry);
    expect($editor->entries($data))->toHaveCount(2)
        ->and($editor->entries($data)[0]->type)->toBe('path');
});

test('repository editor rejects invalid type or empty url', function (): void {
    $editor = new RepositoryEditor();

    expect(fn (): array => $editor->add([], 'npm', 'https://example.com'))
        ->toThrow(InvalidArgumentException::class);

    expect(fn (): array => $editor->add([], 'path', '   '))
        ->toThrow(InvalidArgumentException::class);
});
