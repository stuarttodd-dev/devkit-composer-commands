<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

enum ConfigValueType: string
{
    case Boolean = 'boolean';
    case Enum = 'enum';
    case String = 'string';
    case JsonObject = 'json_object';
}
