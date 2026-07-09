<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final class TerminalDetector
{
    public static function isInteractiveStdin(): bool
    {
        if (! defined('STDIN') || ! is_resource(STDIN)) {
            return false;
        }

        if (function_exists('stream_isatty')) {
            return stream_isatty(STDIN);
        }

        return false;
    }
}
