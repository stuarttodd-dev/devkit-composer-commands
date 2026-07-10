<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ConfigEditor;
use Devkit\ComposerCommands\ConfigValueNormalizer;

test('allow-plugins accepts package name shorthand', function (): void {
    $result = (new ConfigValueNormalizer())->parseForKey('allow-plugins', 'devkit/composer-link');

    expect($result->value)->toBe(['devkit/composer-link' => true])
        ->and($result->adjustments)->not->toBeEmpty();
});

test('allow-plugins repairs json and coerces boolean strings', function (): void {
    $result = (new ConfigValueNormalizer())->parseForKey(
        'allow-plugins',
        "{'devkit/composer-link': 'true',}",
    );

    expect($result->value)->toBe(['devkit/composer-link' => true])
        ->and($result->adjustments)->toContain('Repaired JSON formatting (quotes, trailing commas).');
});

test('allow-plugins converts package list to object map', function (): void {
    $result = (new ConfigValueNormalizer())->parseForKey(
        'allow-plugins',
        '["devkit/composer-link", "vendor/other"]',
    );

    expect($result->value)->toBe([
        'devkit/composer-link' => true,
        'vendor/other' => true,
    ]);
});

test('allow-plugins rejects invalid plugin values', function (): void {
    expect(fn (): Devkit\ComposerCommands\ConfigParseResult => (new ConfigValueNormalizer())->parseForKey(
        'allow-plugins',
        '{"devkit/composer-link": "maybe"}',
    ))->toThrow(InvalidArgumentException::class);
});

test('platform coerces numeric versions to strings', function (): void {
    $result = (new ConfigValueNormalizer())->parseForKey('platform', '{"php": 8.4}');

    expect($result->value)->toBe(['php' => '8.4']);
});

test('discard-changes accepts stash string and boolean values', function (): void {
    $normalizer = new ConfigValueNormalizer();

    expect($normalizer->parseForKey('discard-changes', 'stash')->value)->toBe('stash')
        ->and($normalizer->parseForKey('discard-changes', 'true')->value)->toBeTrue()
        ->and($normalizer->parseForKey('discard-changes', 'false')->value)->toBeFalse();
});

test('preferred-install accepts dist and source', function (): void {
    $normalizer = new ConfigValueNormalizer();

    expect($normalizer->parseForKey('preferred-install', 'dist')->value)->toBe('dist')
        ->and($normalizer->parseForKey('preferred-install', 'source')->value)->toBe('source');
});

test('config editor parseForKey delegates to normalizer', function (): void {
    $editor = new ConfigEditor();
    $result = $editor->parseForKey('allow-plugins', 'devkit/composer-link');

    expect($result->value)->toBe(['devkit/composer-link' => true]);
});
