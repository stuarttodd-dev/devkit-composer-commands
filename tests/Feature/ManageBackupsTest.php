<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ComposerJsonBackupRepository;
use Devkit\ComposerCommands\DevkitApplication;
use Symfony\Component\Console\Tester\CommandTester;

test('manage backups menu creates a timestamped snapshot', function (): void {
    $dir = devkitTempProject(['name' => 't/t', 'require' => []]);
    $tester = new CommandTester((new DevkitApplication())->find('manage'));
    $tester->setInputs([
        '8',   // Backups
        '1',   // Create backup now
        'qa snapshot',
        '4',   // Back to main menu
        '10',  // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Backup saved:');

    $backupDir = $dir . '/.devkit-composer-manager/backups';
    expect(is_dir($backupDir))->toBeTrue()
        ->and(glob($backupDir . '/*.json'))->not->toBeEmpty();
});

test('manage backups menu restores a snapshot and runs composer update', function (): void {
    $dir = devkitTempProject(['name' => 't/t']);
    file_put_contents(
        $dir . '/composer.json',
        json_encode(['name' => 't/t', 'require' => new stdClass()], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)
    );

    $repo = new ComposerJsonBackupRepository($dir . '/composer.json');
    $backup = $repo->createBackup('golden');

    file_put_contents(
        $dir . '/composer.json',
        json_encode(['name' => 't/t', 'require' => ['psr/log' => '*']], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)
    );

    $tester = new CommandTester((new DevkitApplication())->find('manage'));
    $tester->setInputs([
        '8',   // Backups
        '2',   // Restore from backup
        '1',   // pick backup
        'y',   // confirm restore
        'y',   // back up current before restoring
        '4',   // Back to main menu
        '10',  // Exit
    ]);
    $tester->execute(['--dir' => $dir], ['interactive' => true]);

    expect($tester->getStatusCode())->toBe(0)
        ->and($tester->getDisplay())->toContain('Back up current composer.json before restoring?')
        ->and($tester->getDisplay())->toContain('Restored composer.json from')
        ->and($tester->getDisplay())->toContain('Running composer update')
        ->and($tester->getDisplay())->toContain('composer update completed');

    $data = json_decode(file_get_contents($dir . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($data['require'] ?? [])->toBe([]);

    expect($repo->listBackups())->toHaveCount(2)
        ->and(is_file($dir . '/composer.json.bak'))->toBeTrue();
});
