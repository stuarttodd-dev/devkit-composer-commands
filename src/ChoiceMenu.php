<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

/**
 * Aligns numbered console menus with Symfony ChoiceQuestion (1-based keys).
 */
final class ChoiceMenu
{
    /**
     * @param list<string> $labels
     *
     * @return array<int, string>
     */
    public static function indexed(array $labels): array
    {
        $indexed = [];
        foreach ($labels as $index => $label) {
            $indexed[$index + 1] = $label;
        }

        return $indexed;
    }

    /**
     * Symfony ChoiceQuestion with associative keys returns the key (e.g. "1"), not the label.
     *
     * @param list<string> $labels
     */
    public static function resolveAnswer(mixed $answer, array $labels): ?string
    {
        if ($labels === []) {
            return null;
        }

        if (is_string($answer) && in_array($answer, $labels, true)) {
            return $answer;
        }

        $indexed = self::indexed($labels);
        $key = null;

        if (is_int($answer)) {
            $key = $answer;
        } elseif (is_string($answer) && ctype_digit($answer)) {
            $key = (int) $answer;
        }

        if ($key !== null && isset($indexed[$key])) {
            return $indexed[$key];
        }

        return null;
    }
}
