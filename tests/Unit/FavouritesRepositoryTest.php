<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ComposerJsonStore;
use Devkit\ComposerCommands\FavouritesRepository;

test('reads favourites from devkit-composer-ui legacy extra key', function (): void {
    $base = sys_get_temp_dir() . '/devkit-fav-ui-legacy-' . uniqid('', true);
    mkdir($base);
    $path = $base . '/composer.json';
    file_put_contents($path, json_encode([
        'name' => 'x/y',
        'extra' => [
            'devkit-composer-ui' => ['favourites' => ['ui-script']],
        ],
    ], JSON_THROW_ON_ERROR));

    $repo = new FavouritesRepository(new ComposerJsonStore($path));

    expect($repo->getFavouriteNames())->toBe(['ui-script']);
});

test('reads favourites from legacy extra key', function (): void {
    $base = sys_get_temp_dir() . '/devkit-fav-legacy-' . uniqid('', true);
    mkdir($base);
    $path = $base . '/composer.json';
    file_put_contents($path, json_encode([
        'name' => 'x/y',
        'extra' => [
            'devkit-composer-commands' => ['favourites' => ['legacy-script']],
        ],
    ], JSON_THROW_ON_ERROR));

    $repo = new FavouritesRepository(new ComposerJsonStore($path));

    expect($repo->getFavouriteNames())->toBe(['legacy-script']);
});

test('reads and writes favourites in extra', function (): void {
    $base = sys_get_temp_dir() . '/devkit-fav-' . uniqid('', true);
    mkdir($base);
    $path = $base . '/composer.json';
    file_put_contents($path, json_encode([
        'name' => 'x/y',
        'scripts' => ['s' => 'echo 1'],
    ], JSON_THROW_ON_ERROR));

    $store = new ComposerJsonStore($path);
    $repo = new FavouritesRepository($store);

    expect($repo->getFavouriteNames())->toBe([]);

    $store->backup();
    $repo->add('s');

    $repo2 = new FavouritesRepository(new ComposerJsonStore($path));
    expect($repo2->getFavouriteNames())->toBe(['s']);
    expect($repo2->isFavourite('s'))->toBeTrue();

    $store->backup();
    $repo2->remove('s');
    expect((new FavouritesRepository(new ComposerJsonStore($path)))->getFavouriteNames())->toBe([]);
});
