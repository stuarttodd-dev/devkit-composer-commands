<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ScriptDefinition;
use Devkit\ComposerCommands\ScriptValidator;

test('script validator accepts valid names and lines', function (): void {
    $validator = new ScriptValidator();

    expect($validator->validateName('tests')->valid)->toBeTrue()
        ->and($validator->validateLines(['echo ok'])->valid)->toBeTrue()
        ->and($validator->validateDefinition(new ScriptDefinition('build', ['@composer test']))->valid)->toBeTrue();
});

test('script validator rejects invalid names and empty lines', function (): void {
    $validator = new ScriptValidator();

    expect($validator->validateName('bad name')->valid)->toBeFalse()
        ->and($validator->validateName('')->valid)->toBeFalse()
        ->and($validator->validateLines([])->valid)->toBeFalse()
        ->and($validator->validateLines(['   '])->valid)->toBeFalse();
});
