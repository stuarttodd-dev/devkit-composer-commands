<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ListFilterValidator;

test('list filter validator accepts plain substring filters', function (): void {
    $validator = new ListFilterValidator();

    expect($validator->validateFilter('test', false)->valid)->toBeTrue();
});

test('list filter validator validates regex filters', function (): void {
    $validator = new ListFilterValidator();

    expect($validator->validateFilter('/^test/', true)->valid)->toBeTrue()
        ->and($validator->validateFilter('[invalid', true)->valid)->toBeFalse()
        ->and($validator->validateFilter('', false)->valid)->toBeFalse();
});
