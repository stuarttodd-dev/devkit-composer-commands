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
        $io->title('devkit-composer-ui');
        $io->section('Install in a project');
        $io->writeln([
            '  composer require devkit/composer-ui',
            '',
        ]);
        $io->section('Interactive manager');
        $io->writeln([
            '  php bin/devkit-composer-ui          # TTY: Symfony TUI manage UI',
            '  composer commands:manage',
            '',
            '  Full-screen filterable lists and prompts (symfony/tui on PHP 8.4+) in a TTY.',
            '  Scripts, dependencies, autoload, autoload-dev, config, repositories — preview + confirm.',
            '',
        ]);
        $io->section('Add script aliases to composer.json');
        $io->writeln(<<<'TXT'
  "scripts": {
    "commands:manage": "vendor/bin/devkit-composer-ui manage",
    "commands:list": "vendor/bin/devkit-composer-ui list",
    "commands:run": "vendor/bin/devkit-composer-ui run",
    "commands:favourite": "vendor/bin/devkit-composer-ui favourite",
    "commands:add": "vendor/bin/devkit-composer-ui add",
    "commands:edit": "vendor/bin/devkit-composer-ui edit",
    "commands:remove": "vendor/bin/devkit-composer-ui remove",
    "commands:guide": "vendor/bin/devkit-composer-ui guide",
    "commands:help": "vendor/bin/devkit-composer-ui help",
    "commands:cli": "vendor/bin/devkit-composer-ui list-commands"
  }
TXT);
        $io->section('Examples');
        $io->listing([
            'composer commands:manage (interactive composer.json UI)',
            'composer commands:list (Composer scripts in the project; same as the default command)',
            'vendor/bin/devkit-composer-ui list-commands (this app’s CLI subcommands: run, add, …)',
            'composer commands:list --filter=test',
            'composer commands:run',
            'composer commands:run tests',
            'composer commands:favourite add tests',
            'composer commands:favourite list',
        ]);
        $io->section('Favourites');
        $io->writeln('Favourites are stored under extra.devkit-composer-ui.favourites in composer.json.');
        $io->writeln(
            'Timestamped backups live in .devkit-composer-ui/backups/; '
            . 'composer.json.bak is written before each edit.',
        );
        $io->newLine();
        $io->comment(
            'For command-specific options: vendor/bin/devkit-composer-ui help <command> (e.g. help run).'
        );

        return Command::SUCCESS;
    }
}
