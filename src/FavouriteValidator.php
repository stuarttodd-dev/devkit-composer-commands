<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class FavouriteValidator
{
    /** @var list<string> */
    private const array ACTIONS = ['add', 'remove', 'list'];

    public function validateAction(string $action): ValidationResult
    {
        $action = strtolower(trim($action));
        if (! in_array($action, self::ACTIONS, true)) {
            return ValidationResult::fail('Action must be add, remove, or list.');
        }

        return ValidationResult::pass();
    }

    public function validateScriptName(string $name): ValidationResult
    {
        return (new ScriptValidator())->validateName($name);
    }
}
