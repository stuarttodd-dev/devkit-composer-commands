<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class PackageValidator
{
    public function validatePackageName(string $name): ValidationResult
    {
        $name = trim($name);
        if ($name === '') {
            return ValidationResult::fail('Package name cannot be empty.');
        }

        if (! PackagistSearch::looksLikePackageName($name)) {
            return ValidationResult::fail('Package name must be vendor/package format.');
        }

        return ValidationResult::pass();
    }

    public function validateSearchTerm(string $term): ValidationResult
    {
        $term = trim($term);
        if ($term === '') {
            return ValidationResult::fail('Search term cannot be empty.');
        }

        if (strlen($term) < 2) {
            return ValidationResult::fail('Search term must be at least 2 characters.');
        }

        if (strlen($term) > 128) {
            return ValidationResult::fail('Search term is too long.');
        }

        return ValidationResult::pass();
    }

    public function validateConstraint(string $constraint): ValidationResult
    {
        $constraint = trim($constraint);
        if ($constraint === '') {
            return ValidationResult::fail('Version constraint cannot be empty.');
        }

        if (strlen($constraint) > 256) {
            return ValidationResult::fail('Version constraint is too long.');
        }

        if (preg_match('/^[*\s\w\.@^~>=<,&|-]+$/', $constraint) !== 1) {
            return ValidationResult::fail('Version constraint contains invalid characters.');
        }

        return ValidationResult::pass();
    }

    public function validatePackageOrSearchTerm(string $input): ValidationResult
    {
        $input = trim($input);
        if (PackagistSearch::looksLikePackageName($input)) {
            return $this->validatePackageName($input);
        }

        return $this->validateSearchTerm($input);
    }
}
