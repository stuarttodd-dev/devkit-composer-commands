<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final class ScriptLinesParser
{
    /**
     * @return list<string>
     */
    public static function parse(string $text): array
    {
        $text = str_replace("\r\n", "\n", $text);
        $lines = explode("\n", $text);

        while ($lines !== [] && trim($lines[array_key_last($lines)]) === '') {
            array_pop($lines);
        }

        $out = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $out[] = $trimmed;
            }
        }

        return $out;
    }
}
