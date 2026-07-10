<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

/**
 * Process environment for Composer subprocesses.
 *
 * This package always adjusts composer.json, so inherited COMPOSER overrides
 * (for example composer.local.json in Docker) must not reach Composer CLI.
 */
final class ComposerProcessEnvironment
{
    /**
     * @return array<string, string>
     */
    public static function create(): array
    {
        /** @var array<string, string>|false $raw */
        $raw = getenv();
        /** @var array<string, string> $environment */
        $environment = $raw === false ? [] : $raw;

        unset($environment['COMPOSER']);
        $environment['COMPOSER'] = 'composer.json';

        return $environment;
    }
}
