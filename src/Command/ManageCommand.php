<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Devkit\ComposerCommands\ComposerCli;
use Devkit\ComposerCommands\Interactive\InteractiveManager;
use Devkit\ComposerCommands\Interactive\PromptBridge;
use Devkit\ComposerCommands\Interactive\TerminalUi;
use Devkit\ComposerCommands\Interactive\TuiSelector;
use Devkit\ComposerCommands\TerminalDetector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'manage',
    description: 'Interactive menu to manage composer.json scripts, dependencies, autoload, and config'
)]
final class ManageCommand extends ProjectAwareCommand
{
    #[\Override]
    protected function configure(): void
    {
        $this->configureProjectOption();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->isInteractive() === false) {
            $io->error('The manage command requires an interactive terminal. Run without --no-interaction.');

            return Command::FAILURE;
        }

        $store = $this->bootStore($input, $io);
        if (!$store instanceof \Devkit\ComposerCommands\ComposerJsonStore) {
            return Command::FAILURE;
        }

        $root = $this->resolveProjectRoot($input);
        $ui = new TerminalUi($io, $output);

        $tuiSelector = null;
        if (class_exists(\Symfony\Component\Tui\Tui::class) && TerminalDetector::isInteractiveStdin()) {
            $tuiSelector = new TuiSelector();
        }

        $prompts = new PromptBridge($ui, $tuiSelector);

        $manager = new InteractiveManager(
            $ui,
            $prompts,
            $store,
            $root,
            $this->runner($input),
            new ComposerCli($root),
            $tuiSelector,
        );

        return $manager->run();
    }
}
