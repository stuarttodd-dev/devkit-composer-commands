<?php

declare(strict_types=1);

use Devkit\ComposerCommands\DependencyCatalog;

test('lists require and require-dev packages excluding php and ext', function (): void {
    $catalog = new DependencyCatalog();
    $data = [
        'require' => [
            'php' => '^8.3',
            'ext-json' => '*',
            'symfony/console' => '^7.0',
        ],
        'require-dev' => [
            'pestphp/pest' => '^3.0',
        ],
    ];

    $require = $catalog->requirePackages($data);
    $dev = $catalog->requireDevPackages($data);

    expect($require)->toHaveCount(1)
        ->and($require[0]->name)->toBe('symfony/console')
        ->and($require[0]->constraint)->toBe('^7.0')
        ->and($dev)->toHaveCount(1)
        ->and($dev[0]->name)->toBe('pestphp/pest');
});
