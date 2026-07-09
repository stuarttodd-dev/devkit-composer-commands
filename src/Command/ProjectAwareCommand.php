<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Devkit\ComposerCommands\ComposerJsonStore;
use Devkit\ComposerCommands\FavouritesRepository;
use Devkit\ComposerCommands\ProjectRootResolver;
use Devkit\ComposerCommands\ScriptCatalog;
use Devkit\ComposerCommands\ScriptRunner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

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
