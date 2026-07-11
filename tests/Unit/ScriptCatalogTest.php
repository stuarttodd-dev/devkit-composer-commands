<?php

declare(strict_types=1);

use Devkit\ComposerCommands\ScriptCatalog;

test('normalises string and array script definitions', function (): void {
    $catalog = new ScriptCatalog();
    $scripts = $catalog->fromComposerData([
        'scripts' => [
            'a' => 'one',
            'b' => ['two', 'three'],
        ],
    ]);

    expect($scripts)->toHaveCount(2);
    expect($scripts[0]->name)->toBe('a');
    expect($scripts[0]->lines)->toBe(['one']);
    expect($scripts[1]->name)->toBe('b');
    expect($scripts[1]->lines)->toBe(['two', 'three']);
});

test('finds script definition by name', function (): void {
    $catalog = new ScriptCatalog();
    $scripts = $catalog->fromComposerData([
        'scripts' => ['build' => 'echo build', 'test' => 'echo test'],
    ]);

    expect(ScriptCatalog::findByName($scripts, 'build')?->lines)->toBe(['echo build'])
        ->and(ScriptCatalog::findByName($scripts, 'missing'))->toBeNull();
});

test('validates script names', function (): void {
    expect(ScriptCatalog::isValidScriptName('tests'))->toBeTrue()
        ->and(ScriptCatalog::isValidScriptName('foo:bar'))->toBeTrue()
        ->and(ScriptCatalog::isValidScriptName(''))->toBeFalse()
        ->and(ScriptCatalog::isValidScriptName('bad name'))->toBeFalse();
});
