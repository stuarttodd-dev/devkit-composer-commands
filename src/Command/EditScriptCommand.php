<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Devkit\ComposerCommands\ChoiceMenu;
use Devkit\ComposerCommands\ScriptCatalog;
use Devkit\ComposerCommands\ScriptDefinition;
use Devkit\ComposerCommands\ScriptValidator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'edit',
    description: 'Change an existing script definition'
)]
final class EditScriptCommand extends ProjectAwareCommand
{
    #[\Override]
    protected function configure(): void
    {
        $this->configureProjectOption();
        $this->addArgument('name', InputArgument::OPTIONAL, 'Script name');
        $this->addOption(
            'line',
            null,
            InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
            'New command lines (replaces entire definition)'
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
        $scriptsList = $catalog->fromComposerData($data);
        $names = array_map(static fn (\Devkit\ComposerCommands\ScriptDefinition $s): string => $s->name, $scriptsList);

        if ($names === []) {
            $io->warning('No scripts to edit.');

            return Command::FAILURE;
        }

        $name = $input->getArgument('name');
        if (! is_string($name) || $name === '') {
            if ($input->isInteractive() === false) {
                $io->error('Script name is required with --no-interaction.');

                return Command::FAILURE;
            }

            $question = new ChoiceQuestion('Which script do you want to edit?', ChoiceMenu::indexed($names));
            $picked = $io->askQuestion($question);
            $name = ChoiceMenu::resolveAnswer($picked, $names) ?? (is_string($picked) ? $picked : '');
        }

        if ($name === '' || ! in_array($name, $names, true)) {
            $io->error(sprintf('Unknown script "%s".', $name));

            return Command::FAILURE;
        }

        $lines = $input->getOption('line');
        if (! is_array($lines)) {
            $lines = [];
        }

        $lines = array_values(array_filter($lines, static fn ($l): bool => is_string($l) && $l !== ''));

        if ($lines === [] && $input->isInteractive()) {
            $current = ScriptCatalog::findByName($scriptsList, $name);
            $io->writeln(sprintf('Current definition for <info>%s</info>:', $name));
            $io->block($current?->formatForDisplay() ?? '');
            $io->writeln('Enter new command lines. Empty line to finish.');
            while (true) {
                $line = $io->ask('Line');
                if (! is_string($line) || trim($line) === '') {
                    break;
                }

                $lines[] = $line;
            }
        }

        if ($lines === []) {
            $io->error('Provide new lines with --line=... or enter them interactively.');

            return Command::FAILURE;
        }

        $linesValidation = (new ScriptValidator())->validateLines($lines);
        if (! $linesValidation->valid) {
            $io->error($linesValidation->message);

            return Command::FAILURE;
        }

        $def = new ScriptDefinition($name, $lines);
        $data = $store->read();
        $scripts = $data['scripts'] ?? [];
        if (! is_array($scripts)) {
            $scripts = [];
        }

        $scripts[$name] = $def->toComposerValue();
        $data['scripts'] = $scripts;

        $store->backup();
        $store->write($data);

        $io->success(sprintf('Updated script "%s".', $name));

        return Command::SUCCESS;
    }
}
