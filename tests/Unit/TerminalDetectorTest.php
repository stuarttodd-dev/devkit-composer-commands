<?php

declare(strict_types=1);

use Devkit\ComposerCommands\TerminalDetector;

test('terminal detector returns boolean for stdin', function (): void {
    expect(TerminalDetector::isInteractiveStdin())->toBeBool();
});
