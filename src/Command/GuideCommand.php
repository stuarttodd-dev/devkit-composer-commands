<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'guide',
    description: 'Show how to wire this tool via Composer scripts and common workflows'
)]
final class GuideCommand extends Command
{
    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('devkit-composer-manager');
        $io->section('Install in a project');
        $io->writeln([
            '  composer require devkit/composer-manager',
            '',
        ]);
        $io->section('Interactive manager');
        $io->writeln([
            '  php bin/devkit-composer-manager          # TTY: Symfony TUI manage UI',
            '  composer commands:manage',
            '',
            '  Full-screen filterable lists and prompts (symfony/tui on PHP 8.4+) in a TTY.',
            '  Scripts, dependencies, autoload, autoload-dev, config, repositories — preview + confirm.',
            '',
        ]);
        $io->section('Add script aliases to composer.json');
        $io->writeln(<<<'TXT'
  "scripts": {
    "commands:manage": "vendor/bin/devkit-composer-manager manage",
    "commands:list": "vendor/bin/devkit-composer-manager list",
    "commands:run": "vendor/bin/devkit-composer-manager run",
    "commands:favourite": "vendor/bin/devkit-composer-manager favourite",
    "commands:add": "vendor/bin/devkit-composer-manager add",
    "commands:edit": "vendor/bin/devkit-composer-manager edit",
    "commands:remove": "vendor/bin/devkit-composer-manager remove",
    "commands:guide": "vendor/bin/devkit-composer-manager guide",
    "commands:help": "vendor/bin/devkit-composer-manager help",
    "commands:cli": "vendor/bin/devkit-composer-manager list-commands"
  }
TXT);
        $io->section('Examples');
        $io->listing([
            'composer commands:manage (interactive composer.json UI)',
            'composer commands:list (Composer scripts in the project; same as the default command)',
            'vendor/bin/devkit-composer-manager list-commands (this app’s CLI subcommands: run, add, …)',
            'composer commands:list --filter=test',
            'composer commands:run',
            'composer commands:run tests',
            'composer commands:favourite add tests',
            'composer commands:favourite list',
        ]);
        $io->section('Favourites');
        $io->writeln('Favourites are stored under extra.devkit-composer-manager.favourites in composer.json.');
        $io->writeln(
            'Timestamped backups live in .devkit-composer-manager/backups/; '
            . 'composer.json.bak is written before each edit.',
        );
        $io->newLine();
        $io->comment(
            'For command-specific options: vendor/bin/devkit-composer-manager help <command> (e.g. help run).'
        );

        return Command::SUCCESS;
    }
}
