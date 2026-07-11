<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class ListFilterValidator
{
    public function validateFilter(string $filter, bool $useRegex): ValidationResult
    {
        $filter = trim($filter);
        if ($filter === '') {
            return ValidationResult::fail('Filter cannot be empty.');
        }

        if (! $useRegex) {
            return ValidationResult::pass();
        }

        set_error_handler(static fn(): bool => true);
        $valid = @preg_match($filter, '') !== false;
        restore_error_handler();

        if (! $valid) {
            return ValidationResult::fail('Invalid PCRE filter pattern.');
        }

        return ValidationResult::pass();
    }
}
