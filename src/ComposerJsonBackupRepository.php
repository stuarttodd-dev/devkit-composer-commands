<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use Composer\Json\JsonFile;
use InvalidArgumentException;
use RuntimeException;

/**
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 */
final readonly class ComposerJsonBackupRepository
{
    public const string BACKUP_DIR = '.devkit-composer-manager/backups';

    public function __construct(
        private string $composerJsonPath,
    ) {
    }

    public function backupDirectory(): string
    {
        return dirname($this->composerJsonPath) . '/' . self::BACKUP_DIR;
    }

    /**
     * @return list<ComposerJsonBackup>
     */
    public function listBackups(): array
    {
        $dir = $this->backupDirectory();
        if (! is_dir($dir)) {
            return [];
        }

        $entries = [];
        foreach (scandir($dir) ?: [] as $file) {
            if (! str_ends_with($file, '.json')) {
                continue;
            }

            $path = $dir . '/' . $file;
            if (! is_file($path)) {
                continue;
            }

            $entries[] = $this->entryFromPath($path, $file);
        }

        usort(
            $entries,
            static fn (ComposerJsonBackup $a, ComposerJsonBackup $b): int => $b->createdAt <=> $a->createdAt
        );

        return $entries;
    }

    public function createBackup(?string $note = null): ComposerJsonBackup
    {
        $store = new ComposerJsonStore($this->composerJsonPath);
        $data = $store->snapshot();

        $dir = $this->backupDirectory();
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException(sprintf('Could not create backup directory %s', $dir));
        }

        $id = $this->generateBackupId($note);
        $target = $dir . '/' . $id;

        try {
            (new JsonFile($target))->write($data);
        } catch (\Throwable $throwable) {
            throw new RuntimeException(
                sprintf('Could not write backup file %s: %s', $target, $throwable->getMessage()),
                0,
                $throwable,
            );
        }

        if ($note !== null && trim($note) !== '') {
            file_put_contents($target . '.note', trim($note));
        }

        clearstatcache(true, $target);

        return $this->entryFromPath($target, $id);
    }

    public function restore(string $id, bool $backupCurrent = false): void
    {
        $source = $this->resolveBackupPath($id);
        if (! is_readable($source)) {
            throw new RuntimeException(sprintf('Backup file not found: %s', $id));
        }

        $store = new ComposerJsonStore($this->composerJsonPath);

        if ($backupCurrent) {
            $store->backup();
            $this->createBackup('auto-before-restore');
        }

        try {
            /** @var array<string, mixed> $data */
            $data = (new JsonFile($source))->read();
        } catch (\Throwable $throwable) {
            throw new RuntimeException(
                sprintf('Could not read backup file %s: %s', $id, $throwable->getMessage()),
                0,
                $throwable,
            );
        }

        $store->write($data);
    }

    public function delete(string $id): void
    {
        $path = $this->resolveBackupPath($id);
        if (! is_file($path)) {
            throw new RuntimeException(sprintf('Backup file not found: %s', $id));
        }

        if (! unlink($path)) {
            throw new RuntimeException(sprintf('Could not delete backup %s', $id));
        }

        $notePath = $path . '.note';
        if (is_file($notePath)) {
            unlink($notePath);
        }
    }

    private function entryFromPath(string $path, string $id): ComposerJsonBackup
    {
        $note = null;
        $notePath = $path . '.note';
        if (is_file($notePath)) {
            $noteContent = file_get_contents($notePath);
            if (is_string($noteContent) && trim($noteContent) !== '') {
                $note = trim($noteContent);
            }
        }

        return new ComposerJsonBackup(
            id: $id,
            path: $path,
            createdAt: (int) filemtime($path),
            sizeBytes: (int) filesize($path),
            note: $note,
        );
    }

    private function generateBackupId(?string $note): string
    {
        $stamp = date('Ymd-His');
        if ($note === null || trim($note) === '') {
            return $stamp . '.json';
        }

        $slug = strtolower(trim($note));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '') {
            return $stamp . '.json';
        }

        $slug = substr($slug, 0, 48);

        return $stamp . '-' . $slug . '.json';
    }

    private function resolveBackupPath(string $id): string
    {
        $id = basename($id);
        if (in_array($id, ['', '.', '..'], true)) {
            throw new InvalidArgumentException('Invalid backup id.');
        }

        if (! str_ends_with($id, '.json')) {
            throw new InvalidArgumentException('Invalid backup id.');
        }

        return $this->backupDirectory() . '/' . $id;
    }
}
