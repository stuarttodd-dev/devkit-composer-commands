<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Devkit\ComposerCommands\ScriptDefinition;
use Devkit\ComposerCommands\ScriptValidator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'add',
    description: 'Add a script to composer.json'
)]
final class AddScriptCommand extends ProjectAwareCommand
{
    #[\Override]
    protected function configure(): void
    {
        $this->configureProjectOption();
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Script name');
        $this->addOption(
            'line',
            null,
            InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
            'Command line (repeat for multiple lines / array script)'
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

        $name = $input->getOption('name');
        if (! is_string($name) || $name === '') {
            $name = '';
        }

        if ($name === '' && $input->isInteractive()) {
            $asked = $io->ask('Script name');
            $name = is_string($asked) ? $asked : '';
        }

        $scriptValidator = new ScriptValidator();
        $nameValidation = $scriptValidator->validateName($name);
        if (! $nameValidation->valid) {
            $io->error($nameValidation->message);

            return Command::FAILURE;
        }

        $lines = $input->getOption('line');
        if (! is_array($lines)) {
            $lines = [];
        }

        $lines = array_values(array_filter($lines, static fn ($l): bool => is_string($l) && $l !== ''));

        if ($lines === [] && $input->isInteractive()) {
            $io->writeln('Enter command lines. Empty line to finish.');
            while (true) {
                $line = $io->ask('Line');
                if (! is_string($line) || trim($line) === '') {
                    break;
                }

                $lines[] = $line;
            }
        }

        if ($lines === []) {
            $io->error('At least one command line is required.');

            return Command::FAILURE;
        }

        $linesValidation = $scriptValidator->validateLines($lines);
        if (! $linesValidation->valid) {
            $io->error($linesValidation->message);

            return Command::FAILURE;
        }

        $data = $store->read();
        $scripts = $data['scripts'] ?? [];
        if (! is_array($scripts)) {
            $scripts = [];
        }

        if (isset($scripts[$name])) {
            $io->error(sprintf('Script "%s" already exists. Use edit instead.', $name));

            return Command::FAILURE;
        }

        $def = new ScriptDefinition($name, $lines);
        $scripts[$name] = $def->toComposerValue();
        $data['scripts'] = $scripts;

        $store->backup();
        $store->write($data);

        $io->success(sprintf('Added script "%s".', $name));

        return Command::SUCCESS;
    }
}
