<?php

declare(strict_types=1);

use Devkit\ComposerCommands\PackagistSearch;

test('parses packagist search json from fixture url', function (): void {
    $fixture = sys_get_temp_dir() . '/packagist-fixture-' . uniqid('', true) . '.json';
    file_put_contents($fixture, json_encode([
        'results' => [
            ['name' => 'symfony/console', 'description' => 'Symfony Console', 'downloads' => 120_000_000, 'favers' => 9_500],
            ['name' => 'illuminate/console', 'description' => 'Illuminate Console', 'downloads' => 45_000_000, 'favers' => 1_200],
        ],
    ], JSON_THROW_ON_ERROR));

    $search = new PackagistSearch('file://' . $fixture);
    $page = $search->search('console', 5);

    expect($page->results)->toHaveCount(2)
        ->and($page->page)->toBe(1)
        ->and($page->perPage)->toBe(5)
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->results[0]['name'])->toBe('symfony/console')
        ->and($page->results[0]['installs'])->toBe(120_000_000)
        ->and($page->results[0]['stars'])->toBe(9_500)
        ->and($page->results[0]['url'])->toBe('https://packagist.org/packages/symfony%2Fconsole');

    unlink($fixture);
});

test('sorts packagist search results by installs then stars', function (): void {
    $fixture = sys_get_temp_dir() . '/packagist-sort-' . uniqid('', true) . '.json';
    file_put_contents($fixture, json_encode([
        'results' => [
            ['name' => 'low/low', 'downloads' => 100, 'favers' => 50],
            ['name' => 'high/high', 'downloads' => 10_000, 'favers' => 1],
            ['name' => 'tie/a', 'downloads' => 5_000, 'favers' => 10],
            ['name' => 'tie/b', 'downloads' => 5_000, 'favers' => 20],
        ],
    ], JSON_THROW_ON_ERROR));

    $search = new PackagistSearch('file://' . $fixture);
    $page = $search->search('devkit', 10);

    expect(array_column($page->results, 'name'))->toBe([
        'high/high',
        'tie/b',
        'tie/a',
        'low/low',
    ]);

    unlink($fixture);
});

test('parses packagist search pagination metadata', function (): void {
    $fixtureDir = sys_get_temp_dir() . '/packagist-pages-' . uniqid('', true);
    mkdir($fixtureDir);

    file_put_contents($fixtureDir . '/search-1.json', json_encode([
        'results' => [
            ['name' => 'composer/composer', 'description' => 'Composer', 'downloads' => 1, 'favers' => 1],
        ],
        'total' => 2,
        'next' => 'https://packagist.org/search.json?q=composer&page=2',
    ], JSON_THROW_ON_ERROR));

    file_put_contents($fixtureDir . '/search-2.json', json_encode([
        'results' => [
            ['name' => 'composer/semver', 'description' => 'Semver', 'downloads' => 1, 'favers' => 1],
        ],
        'total' => 2,
    ], JSON_THROW_ON_ERROR));

    $search = new PackagistSearch('file://' . $fixtureDir . '/search-{page}.json');

    $pageOne = $search->search('composer', 1, 1);
    $pageTwo = $search->search('composer', 1, 2);

    expect($pageOne->results[0]['name'])->toBe('composer/composer')
        ->and($pageOne->hasNextPage)->toBeTrue()
        ->and($pageOne->total)->toBe(2)
        ->and($pageOne->totalPages())->toBe(2)
        ->and($pageTwo->results[0]['name'])->toBe('composer/semver')
        ->and($pageTwo->hasNextPage)->toBeFalse()
        ->and($pageTwo->hasPreviousPage())->toBeTrue()
        ->and($pageTwo->totalPages())->toBe(2);

    array_map(unlink(...), glob($fixtureDir . '/*'));
    rmdir($fixtureDir);
});

test('looks up package metadata from packagist fixture', function (): void {
    $fixture = sys_get_temp_dir() . '/packagist-package-' . uniqid('', true) . '.json';
    file_put_contents($fixture, json_encode([
        'package' => [
            'name' => 'symfony/console',
            'description' => 'Runs Symfony console commands',
            'downloads' => ['total' => 99_000],
            'favers' => 321,
        ],
    ], JSON_THROW_ON_ERROR));

    $search = new PackagistSearch(null, 'file://' . $fixture);
    $result = $search->lookup('symfony/console');

    expect($result)->not->toBeNull()
        ->and($result['name'])->toBe('symfony/console')
        ->and($result['description'])->toBe('Runs Symfony console commands')
        ->and($result['installs'])->toBe(99_000)
        ->and($result['stars'])->toBe(321)
        ->and($result['url'])->toBe('https://packagist.org/packages/symfony%2Fconsole');

    unlink($fixture);
});

test('detects vendor package name format and builds packagist urls', function (): void {
    expect(PackagistSearch::looksLikePackageName('symfony/console'))->toBeTrue()
        ->and(PackagistSearch::looksLikePackageName('console'))->toBeFalse()
        ->and(PackagistSearch::looksLikePackageName('bad name/pkg'))->toBeFalse()
        ->and(PackagistSearch::packageUrl('monolog/monolog'))
        ->toBe('https://packagist.org/packages/monolog%2Fmonolog');
});

test('parses packagist versions from fixture and suggests caret constraints', function (): void {
    $fixture = sys_get_temp_dir() . '/packagist-versions-' . uniqid('', true) . '.json';
    file_put_contents($fixture, json_encode([
        'package' => [
            'name' => 'symfony/console',
            'versions' => [
                'dev-main' => ['version' => 'dev-main', 'version_normalized' => 'dev-main'],
                '6.4.0' => [
                    'version' => 'v6.4.0',
                    'version_normalized' => '6.4.0.0',
                    'time' => '2023-11-29T08:00:00+00:00',
                ],
                '6.3.12' => [
                    'version' => '6.3.12',
                    'version_normalized' => '6.3.12.0',
                    'time' => '2024-01-10T12:00:00+00:00',
                ],
                '6.3.0-beta.1' => [
                    'version' => '6.3.0-beta.1',
                    'version_normalized' => '6.3.0.0-beta.1',
                    'time' => '2023-05-01T00:00:00+00:00',
                ],
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    $search = new PackagistSearch(null, 'file://' . $fixture);
    $options = $search->versions('symfony/console', 10);

    expect($options)->toHaveCount(2)
        ->and($options[0]->version)->toBe('v6.4.0')
        ->and($options[0]->constraint)->toBe('^6.4.0')
        ->and($options[1]->version)->toBe('6.3.12')
        ->and($options[1]->constraint)->toBe('^6.3.12')
        ->and($options[1]->releasedAt)->toBe('2024-01-10T12:00:00+00:00');

    unlink($fixture);
});

test('suggests caret constraints from version strings', function (): void {
    expect(PackagistSearch::suggestedConstraint('6.3.12'))->toBe('^6.3.12')
        ->and(PackagistSearch::suggestedConstraint('v6.4.0'))->toBe('^6.4.0')
        ->and(PackagistSearch::suggestedConstraint('2.1'))->toBe('^2.1')
        ->and(PackagistSearch::suggestedConstraint('dev-main'))->toBe('dev-main');
});
