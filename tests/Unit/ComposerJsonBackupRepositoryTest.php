<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ComposerJsonBackupRepository;
use Devkit\ComposerCommands\ComposerJsonStore;

test('creates lists restores and deletes timestamped composer json backups', function (): void {
    $base = sys_get_temp_dir() . '/devkit-backup-' . uniqid('', true);
    mkdir($base, 0755, true);
    $composerPath = $base . '/composer.json';
    file_put_contents($composerPath, json_encode(['name' => 't/t', 'require' => []], JSON_THROW_ON_ERROR));

    $repo = new ComposerJsonBackupRepository($composerPath);
    expect($repo->listBackups())->toBe([]);

    $backup = $repo->createBackup('before changes');
    expect($backup->note)->toBe('before changes')
        ->and($backup->id)->toEndWith('.json')
        ->and($repo->listBackups())->toHaveCount(1);

    file_put_contents($composerPath, json_encode(['name' => 't/t', 'require' => ['psr/log' => '*']], JSON_THROW_ON_ERROR));

    $repo->restore($backup->id, backupCurrent: true);

    $restored = (new ComposerJsonStore($composerPath))->read();
    expect($restored['require'] ?? [])->toBe([]);

    expect(is_file($base . '/composer.json.bak'))->toBeTrue()
        ->and($repo->listBackups())->toHaveCount(2);

    $repo->delete($backup->id);
    expect($repo->listBackups())->toHaveCount(1);
});

test('restore can skip backing up the current composer json', function (): void {
    $base = sys_get_temp_dir() . '/devkit-backup-skip-' . uniqid('', true);
    mkdir($base, 0755, true);
    $composerPath = $base . '/composer.json';
    file_put_contents($composerPath, json_encode(['name' => 't/t', 'require' => []], JSON_THROW_ON_ERROR));

    $repo = new ComposerJsonBackupRepository($composerPath);
    $backup = $repo->createBackup('snapshot');

    file_put_contents($composerPath, json_encode(['name' => 't/t', 'require' => ['psr/log' => '*']], JSON_THROW_ON_ERROR));

    $repo->restore($backup->id, backupCurrent: false);

    $restored = (new ComposerJsonStore($composerPath))->read();
    expect($restored['require'] ?? [])->toBe([])
        ->and($repo->listBackups())->toHaveCount(1)
        ->and(is_file($base . '/composer.json.bak'))->toBeFalse();
});

test('rejects invalid backup ids', function (): void {
    $base = sys_get_temp_dir() . '/devkit-backup-bad-' . uniqid('', true);
    mkdir($base, 0755, true);
    $composerPath = $base . '/composer.json';
    file_put_contents($composerPath, json_encode(['name' => 't/t'], JSON_THROW_ON_ERROR));

    $repo = new ComposerJsonBackupRepository($composerPath);

    expect(fn (): mixed => $repo->restore('not-a-backup.txt'))
        ->toThrow(InvalidArgumentException::class);
});
