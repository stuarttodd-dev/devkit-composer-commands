<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'favourite',
    description: 'Add, remove, or list favourite scripts (stored in extra.devkit-composer-commands.favourites)'
)]
final class FavouriteCommand extends ProjectAwareCommand
{
    #[\Override]
    protected function configure(): void
    {
        $this->configureProjectOption();
        $this->addArgument('action', InputArgument::REQUIRED, 'One of: add, remove, list');
        $this->addArgument('name', InputArgument::OPTIONAL, 'Script name (for add/remove)');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $rawAction = $input->getArgument('action');
        $action = strtolower(is_string($rawAction) ? $rawAction : '');
        $store = $this->store($input);
        $fav = $this->favourites($store);
        $catalog = $this->catalog();
        $scriptNames = array_map(
            static fn (\Devkit\ComposerCommands\ScriptDefinition $s): string => $s->name,
            $catalog->fromComposerData($store->read())
        );
        $scriptSet = array_flip($scriptNames);

        if ($action === 'list') {
            $names = $fav->getFavouriteNames();
            if ($names === []) {
                $io->text('No favourites yet.');

                return Command::SUCCESS;
            }

            $io->listing($names);

            return Command::SUCCESS;
        }

        $name = $input->getArgument('name');
        if (! is_string($name) || $name === '') {
            $io->error('Script name is required for add/remove.');

            return Command::FAILURE;
        }

        if (! isset($scriptSet[$name])) {
            $io->error(sprintf('Unknown script "%s". It must exist in composer.json scripts.', $name));

            return Command::FAILURE;
        }

        if ($action === 'add') {
            $store->backup();
            $fav->add($name);
            $io->success(sprintf('Marked "%s" as favourite.', $name));

            return Command::SUCCESS;
        }

        if ($action === 'remove') {
            $store->backup();
            $fav->remove($name);
            $io->success(sprintf('Removed favourite "%s".', $name));

            return Command::SUCCESS;
        }

        $io->error('Action must be add, remove, or list.');

        return Command::FAILURE;
    }
}
