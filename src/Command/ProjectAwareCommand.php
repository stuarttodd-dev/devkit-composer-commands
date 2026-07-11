<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Devkit\ComposerCommands\ComposerJsonStore;
use Devkit\ComposerCommands\ComposerJsonValidationException;
use Devkit\ComposerCommands\FavouritesRepository;
use Devkit\ComposerCommands\ProjectRootResolver;
use Devkit\ComposerCommands\ScriptCatalog;
use Devkit\ComposerCommands\ScriptRunner;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class ProjectAwareCommand extends Command
{
    protected function configureProjectOption(): void
    {
        $this->addOption(
            'dir',
            'd',
            InputOption::VALUE_REQUIRED,
            'Directory to search for composer.json (default: current working directory)'
        );
    }

    protected function resolveProjectRoot(InputInterface $input): string
    {
        $dir = $input->getOption('dir');
        $start = is_string($dir) && $dir !== '' ? $dir : (string) getcwd();

        return (new ProjectRootResolver($start))->resolve();
    }

    protected function store(InputInterface $input): ComposerJsonStore
    {
        $root = $this->resolveProjectRoot($input);

        return new ComposerJsonStore($root . '/composer.json');
    }

    protected function bootStore(InputInterface $input, SymfonyStyle $io): ?ComposerJsonStore
    {
        $store = $this->store($input);

        try {
            $result = $store->boot();
        } catch (ComposerJsonValidationException $validationException) {
            $io->error('composer.json failed validation:');
            $io->writeln($validationException->output());

            return null;
        } catch (RuntimeException $runtimeException) {
            $io->error($runtimeException->getMessage());

            return null;
        }

        if ($result->changed) {
            $io->warning('composer.json was adjusted to match the Composer schema:');
            foreach ($result->adjustments as $adjustment) {
                $io->writeln(sprintf('  - %s', $adjustment));
            }

            $io->newLine();
        }

        return $store;
    }

    protected function catalog(): ScriptCatalog
    {
        return new ScriptCatalog();
    }

    protected function favourites(ComposerJsonStore $store): FavouritesRepository
    {
        return new FavouritesRepository($store);
    }

    protected function runner(InputInterface $input): ScriptRunner
    {
        return new ScriptRunner($this->resolveProjectRoot($input));
    }
}
