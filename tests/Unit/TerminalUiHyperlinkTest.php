<?php

declare(strict_types=1);

use Devkit\ComposerCommands\Interactive\TerminalUi;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

test('formatHyperlink emits symfony href tags when decorated', function (): void {
    $output = new BufferedOutput();
    $output->setDecorated(true);

    $ui = new TerminalUi(new SymfonyStyle(new ArrayInput([]), $output), $output);

    $result = $ui->formatHyperlink('https://packagist.org/packages/foo%2Fbar', '[ view ]', 'foo/bar');

    expect($result)->toBe('foo/bar <href=https://packagist.org/packages/foo%2Fbar>[ view ]</>');
});

test('formatHyperlink renders as osc8 terminal hyperlinks after formatting', function (): void {
    $output = new BufferedOutput();
    $output->setDecorated(true);

    $ui = new TerminalUi(new SymfonyStyle(new ArrayInput([]), $output), $output);

    $output->writeln($ui->formatHyperlink('https://packagist.org/packages/foo%2Fbar', '[ view ]'));

    expect($output->fetch())->toContain(TerminalUi::osc8Hyperlink('https://packagist.org/packages/foo%2Fbar', '[ view ]'));
});

test('formatPackagistViewLink renders the url as a clickable href when decorated', function (): void {
    $output = new BufferedOutput();
    $output->setDecorated(true);

    $ui = new TerminalUi(new SymfonyStyle(new ArrayInput([]), $output), $output);

    $url = 'https://packagist.org/packages/composer/semver';
    $result = $ui->formatPackagistViewLink($url);

    expect($result)->toBe(sprintf('<href=%s>%s</>', $url, $url));
});

test('formatPackagistViewLink renders the url as osc8 after formatting', function (): void {
    $output = new BufferedOutput();
    $output->setDecorated(true);

    $ui = new TerminalUi(new SymfonyStyle(new ArrayInput([]), $output), $output);

    $url = 'https://packagist.org/packages/composer/semver';
    $output->writeln($ui->formatPackagistViewLink($url));

    expect($output->fetch())->toContain(TerminalUi::osc8Hyperlink($url, $url));
});

test('formatHyperlink falls back to plain text when not decorated', function (): void {
    $output = new BufferedOutput();
    $output->setDecorated(false);

    $ui = new TerminalUi(new SymfonyStyle(new ArrayInput([]), $output), $output);

    $result = $ui->formatHyperlink('https://packagist.org/packages/foo%2Fbar', '[ view ]', 'foo/bar');

    expect($result)->toBe('foo/bar [ view ] (https://packagist.org/packages/foo%2Fbar)');
});

test('formatPackagistViewLink falls back to plain text when not decorated', function (): void {
    $output = new BufferedOutput();
    $output->setDecorated(false);

    $ui = new TerminalUi(new SymfonyStyle(new ArrayInput([]), $output), $output);

    $url = 'https://packagist.org/packages/composer/semver';

    expect($ui->formatPackagistViewLink($url))->toBe($url);
});
