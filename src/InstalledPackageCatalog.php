<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class InstalledPackageCatalog
{
    public function __construct(
        private string $projectRoot,
    ) {
    }

    /**
     * @return list<InstalledPackage>
     */
    public function packages(): array
    {
        $installedPath = $this->projectRoot . '/vendor/composer/installed.json';
        if (is_readable($installedPath)) {
            return $this->packagesFromInstalledJson($installedPath);
        }

        $lockPath = $this->projectRoot . '/composer.lock';
        if (is_readable($lockPath)) {
            return $this->packagesFromLock($lockPath);
        }

        return [];
    }

    /**
     * @return list<InstalledPackage>
     */
    private function packagesFromInstalledJson(string $path): array
    {
        try {
            /** @var array{packages?: list<array{name?: string, type?: string, version?: string}>} $installed */
            $installed = json_decode(file_get_contents($path) ?: '', true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return $this->normalizePackages($installed['packages'] ?? []);
    }

    /**
     * @return list<InstalledPackage>
     */
    private function packagesFromLock(string $path): array
    {
        try {
            /** @var array{packages?: list<array{name?: string, type?: string, version?: string}>, packages-dev?: list<array{name?: string, type?: string, version?: string}>} $lock */
            $lock = json_decode(file_get_contents($path) ?: '', true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return $this->normalizePackages([
            ...($lock['packages'] ?? []),
            ...($lock['packages-dev'] ?? []),
        ]);
    }

    /**
     * @param list<array{name?: string, type?: string, version?: string}> $rows
     *
     * @return list<InstalledPackage>
     */
    private function normalizePackages(array $rows): array
    {
        $packages = [];
        foreach ($rows as $row) {
            $name = $row['name'] ?? null;
            if (! is_string($name)) {
                continue;
            }

            if ($name === '') {
                continue;
            }

            $type = $row['type'] ?? 'library';
            $version = $row['version'] ?? '';

            $packages[$name] = new InstalledPackage($name, $type, $version);
        }

        $sorted = array_values($packages);
        usort(
            $sorted,
            static function (InstalledPackage $left, InstalledPackage $right): int {
                $plugin = (int) $right->isPlugin() <=> (int) $left->isPlugin();
                if ($plugin !== 0) {
                    return $plugin;
                }

                return strcasecmp($left->name, $right->name);
            },
        );

        return $sorted;
    }
}
