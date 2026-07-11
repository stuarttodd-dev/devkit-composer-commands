<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class ScriptValidator
{
    private const int MAX_LINE_LENGTH = 8192;

    public function validateName(string $name): ValidationResult
    {
        $name = trim($name);
        if ($name === '') {
            return ValidationResult::fail('Script name cannot be empty.');
        }

        if (! ScriptCatalog::isValidScriptName($name)) {
            return ValidationResult::fail('Script name must use letters, digits, ._:- only.');
        }

        return ValidationResult::pass();
    }

    /**
     * @param list<string> $lines
     */
    public function validateLines(array $lines): ValidationResult
    {
        if ($lines === []) {
            return ValidationResult::fail('At least one command line is required.');
        }

        foreach ($lines as $line) {
            if (trim($line) === '') {
                return ValidationResult::fail('Script lines cannot be empty or whitespace.');
            }

            if (str_contains($line, "\0")) {
                return ValidationResult::fail('Script line contains invalid characters.');
            }

            if (strlen($line) > self::MAX_LINE_LENGTH) {
                return ValidationResult::fail('Script line is too long.');
            }
        }

        return ValidationResult::pass();
    }

    public function validateDefinition(ScriptDefinition $definition): ValidationResult
    {
        $name = $this->validateName($definition->name);
        if (! $name->valid) {
            return $name;
        }

        return $this->validateLines($definition->lines);
    }
}
