<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ChoiceMenu;

test('choice menu uses one-based keys matching the numbered table', function (): void {
    expect(ChoiceMenu::indexed(['Add package', 'Remove package', 'Remove script']))->toBe([
        1 => 'Add package',
        2 => 'Remove package',
        3 => 'Remove script',
    ]);
});

test('choice menu resolves symfony associative answer keys to labels', function (): void {
    $labels = ['Add package', 'Remove package', 'Back'];

    expect(ChoiceMenu::resolveAnswer('1', $labels))->toBe('Add package')
        ->and(ChoiceMenu::resolveAnswer('2', $labels))->toBe('Remove package')
        ->and(ChoiceMenu::resolveAnswer('Add package', $labels))->toBe('Add package')
        ->and(ChoiceMenu::resolveAnswer(3, $labels))->toBe('Back')
        ->and(ChoiceMenu::resolveAnswer('Back', $labels))->toBe('Back');
});
