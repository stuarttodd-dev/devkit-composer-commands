<?php

use Rector\Config\RectorConfig;
use Rector\Php84\Rector\MethodCall\NewMethodCallWithoutParenthesesRector;
use Rector\Set\ValueObject\SetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/bin',
        __DIR__ . '/tests',
    ])
    ->withSkip([
        NewMethodCallWithoutParenthesesRector::class,
    ])
    ->withPhpSets(php84: true)
    ->withSets([
        SetList::CARBON,
        SetList::CODE_QUALITY,
        SetList::CODING_STYLE,
        SetList::DEAD_CODE,
        SetList::EARLY_RETURN,
        SetList::INSTANCEOF,
        SetList::PHP_84,
        SetList::TYPE_DECLARATION,
        SetList::STRICT_BOOLEANS
    ]);