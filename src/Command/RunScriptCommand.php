<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Devkit\ComposerCommands\ChoiceMenu;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'run',
    description: 'Run a Composer script by name, or pick one interactively when no name is given'
)]
final class RunScriptCommand extends ProjectAwareCommand
{
    #[\Override]
    protected function configure(): void
    {
        $this->configureProjectOption();
        $this->addArgument('name', InputArgument::OPTIONAL, 'Script name');
        $this->addOption(
            'favourites-only',
            null,
            InputOption::VALUE_NONE,
            'When interactive, only offer favourite scripts'
        );
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $store = $this->bootStore($input, $io);
        if (!$store instanceof \Devkit\ComposerCommands\ComposerJsonStore) {
            return Command::FAILURE;
        }

        $catalog = $this->catalog();
        $data = $store->read();
        $scripts = $catalog->fromComposerData($data);
        $names = array_map(static fn (\Devkit\ComposerCommands\ScriptDefinition $s): string => $s->name, $scripts);
        $nameIndex = array_flip($names);

        $name = $input->getArgument('name');
        if (! is_string($name) || $name === '') {
            if ($input->isInteractive() === false) {
                $io->error('Script name is required when running with --no-interaction.');

                return Command::FAILURE;
            }

            $favouritesOnly = (bool) $input->getOption('favourites-only');
            $choices = $names;
            if ($favouritesOnly) {
                $fav = $this->favourites($store)->getFavouriteNames();
                $choices = array_values(array_filter($names, static fn (string $n): bool => in_array($n, $fav, true)));
            }

            if ($choices === []) {
                $io->warning($favouritesOnly ? 'No favourite scripts defined.' : 'No scripts defined.');

                return Command::FAILURE;
            }

            $question = new ChoiceQuestion('Which script do you want to run?', ChoiceMenu::indexed($choices));
            $question->setNormalizer(static fn ($v): mixed => is_string($v) ? trim($v) : $v);
            $picked = $io->askQuestion($question);
            $name = ChoiceMenu::resolveAnswer($picked, $choices) ?? (is_string($picked) ? $picked : '');
        }

        if ($name === '' || ! isset($nameIndex[$name])) {
            $io->error(sprintf('Unknown script "%s". Use list to see available scripts.', $name));

            return Command::FAILURE;
        }

        $runner = $this->runner($input);
        $exit = $runner->runScript($name);

        return $exit === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
