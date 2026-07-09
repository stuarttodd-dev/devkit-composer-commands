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
        $io->title('devkit-composer-commands');
        $io->section('Install in a project');
        $io->writeln([
            '  composer require devkit/composer-commands',
            '',
        ]);
        $io->section('Interactive manager');
        $io->writeln([
            '  php bin/devkit-composer-commands          # TTY: Symfony TUI manage UI',
            '  composer commands:manage',
            '',
            '  Full-screen filterable lists and prompts (symfony/tui) in a TTY.',
            '  Scripts, dependencies, autoload, autoload-dev, config, repositories — preview + confirm.',
            '',
        ]);
        $io->section('Add script aliases to composer.json');
        $io->writeln(<<<'TXT'
  "scripts": {
    "commands:manage": "vendor/bin/devkit-composer-commands manage",
    "commands:list": "vendor/bin/devkit-composer-commands list",
    "commands:run": "vendor/bin/devkit-composer-commands run",
    "commands:favourite": "vendor/bin/devkit-composer-commands favourite",
    "commands:add": "vendor/bin/devkit-composer-commands add",
    "commands:edit": "vendor/bin/devkit-composer-commands edit",
    "commands:remove": "vendor/bin/devkit-composer-commands remove",
    "commands:guide": "vendor/bin/devkit-composer-commands guide",
    "commands:help": "vendor/bin/devkit-composer-commands help",
    "commands:cli": "vendor/bin/devkit-composer-commands list-commands"
  }
TXT);
        $io->section('Examples');
        $io->listing([
            'composer commands:manage (interactive composer.json UI)',
            'composer commands:list (Composer scripts in the project; same as the default command)',
            'vendor/bin/devkit-composer-commands list-commands (this app’s CLI subcommands: run, add, …)',
            'composer commands:list --filter=test',
            'composer commands:run',
            'composer commands:run tests',
            'composer commands:favourite add tests',
            'composer commands:favourite list',
        ]);
        $io->section('Favourites');
        $io->writeln('Favourites are stored under extra.devkit-composer-commands.favourites in composer.json.');
        $io->writeln('A backup is written to composer.json.bak before mutating that file.');
        $io->newLine();
        $io->comment(
            'For command-specific options: vendor/bin/devkit-composer-commands help <command> (e.g. help run).'
        );

        return Command::SUCCESS;
    }
}
