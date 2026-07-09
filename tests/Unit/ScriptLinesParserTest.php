<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ScriptLinesParser;

test('script lines parser trims trailing blank lines and skips empty lines', function (): void {
    expect(ScriptLinesParser::parse("echo one\necho two\n\n"))->toBe(['echo one', 'echo two'])
        ->and(ScriptLinesParser::parse("  \n\n"))->toBe([]);
});
