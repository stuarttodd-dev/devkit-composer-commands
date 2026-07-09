<?php

declare(strict_types=1);

use Devkit\ComposerCommands\PackagistSearch;

test('parses packagist search json from fixture url', function (): void {
    $fixture = sys_get_temp_dir() . '/packagist-fixture-' . uniqid('', true) . '.json';
    file_put_contents($fixture, json_encode([
        'results' => [
            ['name' => 'symfony/console', 'description' => 'Symfony Console'],
            ['name' => 'illuminate/console', 'description' => 'Illuminate Console'],
        ],
    ], JSON_THROW_ON_ERROR));

    $search = new PackagistSearch('file://' . $fixture);
    $results = $search->search('console', 5);

    expect($results)->toHaveCount(2)
        ->and($results[0]['name'])->toBe('symfony/console')
        ->and($results[0]['description'])->toBe('Symfony Console');

    unlink($fixture);
});

test('detects vendor package name format', function (): void {
    expect(PackagistSearch::looksLikePackageName('symfony/console'))->toBeTrue()
        ->and(PackagistSearch::looksLikePackageName('console'))->toBeFalse()
        ->and(PackagistSearch::looksLikePackageName('bad name/pkg'))->toBeFalse();
});
