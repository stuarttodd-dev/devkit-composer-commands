<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class ConfigOption
{
    /**
     * @param list<string> $choices
     */
    public function __construct(
        public string $key,
        public string $description,
        public ConfigValueType $valueType,
        public string $suggestedDefault,
        public array $choices = [],
    ) {
    }

    public function menuLabel(): string
    {
        return sprintf('%s · %s', $this->key, $this->shortDescription());
    }

    public function shortDescription(int $maxLength = 56): string
    {
        $text = trim($this->description);
        if ($text === '') {
            return '';
        }

        $sentence = preg_split('/(?<=[.!?])\s+/', $text, 2)[0] ?? $text;
        if (strlen($sentence) <= $maxLength) {
            return $sentence;
        }

        return rtrim(substr($sentence, 0, $maxLength - 1)) . '…';
    }

    public function valueHint(): string
    {
        return match ($this->valueType) {
            ConfigValueType::Boolean => 'Choose true or false.',
            ConfigValueType::Enum => 'Choose one of: ' . implode(', ', $this->selectableChoices()) . '.',
            ConfigValueType::String => 'Enter a directory path or string value.',
                ConfigValueType::JsonObject => match ($this->key) {
                'allow-plugins' => 'Pick installed packages to allow or block.',
                'platform' => 'Enter a JSON object, e.g. {"php": "8.4.0"}.',
                default => 'Enter a JSON object or array.',
                },
        };
    }

    public function hasFixedChoices(): bool
    {
        return $this->valueType === ConfigValueType::Boolean
            || $this->valueType === ConfigValueType::Enum;
    }

    /**
     * @return list<string>
     */
    public function selectableChoices(): array
    {
        if ($this->valueType === ConfigValueType::Boolean) {
            return ['true', 'false'];
        }

        return $this->choices;
    }
}
