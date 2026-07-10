<?php

declare(strict_types=1);

use Devkit\ComposerCommands\PackageValidator;

test('package validator accepts vendor package names and constraints', function (): void {
    $validator = new PackageValidator();

    expect($validator->validatePackageName('symfony/console')->valid)->toBeTrue()
        ->and($validator->validateSearchTerm('symfony')->valid)->toBeTrue()
        ->and($validator->validateConstraint('^7.0')->valid)->toBeTrue()
        ->and($validator->validatePackageOrSearchTerm('laravel/framework')->valid)->toBeTrue()
        ->and($validator->validatePackageOrSearchTerm('composer')->valid)->toBeTrue();
});

test('package validator rejects malformed package names and constraints', function (): void {
    $validator = new PackageValidator();

    expect($validator->validatePackageName('not-a-package')->valid)->toBeFalse()
        ->and($validator->validateSearchTerm('a')->valid)->toBeFalse()
        ->and($validator->validateConstraint('')->valid)->toBeFalse()
        ->and($validator->validateConstraint('bad constraint!')->valid)->toBeFalse();
});
