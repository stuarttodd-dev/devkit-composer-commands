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
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'remove',
    description: 'Remove a script from composer.json'
)]
final class RemoveScriptCommand extends ProjectAwareCommand
{
    #[\Override]
    protected function configure(): void
    {
        $this->configureProjectOption();
        $this->addArgument('name', InputArgument::OPTIONAL, 'Script name');
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Do not ask for confirmation');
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
        $scriptsList = $catalog->fromComposerData($data);
        $names = array_map(static fn (\Devkit\ComposerCommands\ScriptDefinition $s): string => $s->name, $scriptsList);

        if ($names === []) {
            $io->warning('No scripts to remove.');

            return Command::FAILURE;
        }

        $name = $input->getArgument('name');
        if (! is_string($name) || $name === '') {
            if ($input->isInteractive() === false) {
                $io->error('Script name is required with --no-interaction.');

                return Command::FAILURE;
            }

            $question = new ChoiceQuestion('Which script do you want to remove?', ChoiceMenu::indexed($names));
            $picked = $io->askQuestion($question);
            $name = ChoiceMenu::resolveAnswer($picked, $names) ?? (is_string($picked) ? $picked : '');
        }

        if ($name === '' || ! in_array($name, $names, true)) {
            $io->error(sprintf('Unknown script "%s".', $name));

            return Command::FAILURE;
        }

        if (! $input->getOption('force')) {
            if ($input->isInteractive() === false) {
                $io->error('Use --force to remove without confirmation, or run interactively.');

                return Command::FAILURE;
            }

            $q = new ConfirmationQuestion(sprintf('Remove script "%s"? [y/N] ', $name), false);
            if (! $io->askQuestion($q)) {
                $io->text('Cancelled.');

                return Command::SUCCESS;
            }
        }

        $data = $store->read();
        $scripts = $data['scripts'] ?? [];
        if (! is_array($scripts)) {
            $scripts = [];
        }

        unset($scripts[$name]);
        $data['scripts'] = $scripts;

        $store->backup();
        $store->write($data);

        $fav = $this->favourites($store);
        if ($fav->isFavourite($name)) {
            $fav->remove($name);
        }

        $io->success(sprintf('Removed script "%s".', $name));

        return Command::SUCCESS;
    }
}
