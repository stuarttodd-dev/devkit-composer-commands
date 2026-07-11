<?php

declare(strict_types=1);

use Devkit\ComposerCommands\FavouriteValidator;

test('favourite validator accepts supported actions and script names', function (): void {
    $validator = new FavouriteValidator();

    expect($validator->validateAction('add')->valid)->toBeTrue()
        ->and($validator->validateAction('list')->valid)->toBeTrue()
        ->and($validator->validateScriptName('tests')->valid)->toBeTrue();
});

test('favourite validator rejects unknown actions and invalid script names', function (): void {
    $validator = new FavouriteValidator();

    expect($validator->validateAction('delete')->valid)->toBeFalse()
        ->and($validator->validateScriptName('bad name')->valid)->toBeFalse();
});
