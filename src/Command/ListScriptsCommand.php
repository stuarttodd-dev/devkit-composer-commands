<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Command;

use Devkit\ComposerCommands\ListFilterValidator;
use Devkit\ComposerCommands\ScriptDefinition;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'list',
    description: 'List Composer scripts in the project'
)]
final class ListScriptsCommand extends ProjectAwareCommand
{
    #[\Override]
    protected function configure(): void
    {
        $this->configureProjectOption();
        $this->addOption(
            'filter',
            'f',
            InputOption::VALUE_REQUIRED,
            'Case-insensitive substring filter on script names'
        );
        $this->addOption(
            'regex',
            null,
            InputOption::VALUE_NONE,
            'Treat --filter as a case-sensitive PCRE pattern'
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
        $favourites = $this->favourites($store)->getFavouriteNames();
        $favSet = array_flip($favourites);

        $filter = $input->getOption('filter');
        $useRegex = (bool) $input->getOption('regex');
        if (is_string($filter) && $filter !== '') {
            $filterValidation = (new ListFilterValidator())->validateFilter($filter, $useRegex);
            if (! $filterValidation->valid) {
                $io->error($filterValidation->message);

                return Command::FAILURE;
            }

            $scripts = array_values(array_filter(
                $scripts,
                function (ScriptDefinition $s) use ($filter, $useRegex): bool {
                    if ($useRegex) {
                        $ok = preg_match($filter, $s->name);

                        return $ok === 1;
                    }

                    return stripos($s->name, $filter) !== false;
                }
            ));
        }

        usort($scripts, function ($a, $b) use ($favSet): int {
            $af = isset($favSet[$a->name]) ? 0 : 1;
            $bf = isset($favSet[$b->name]) ? 0 : 1;
            if ($af !== $bf) {
                return $af <=> $bf;
            }

            return strcasecmp($a->name, $b->name);
        });

        if ($scripts === []) {
            $io->warning('No scripts match.');

            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($scripts as $script) {
            $badge = isset($favSet[$script->name]) ? '*' : ' ';
            $rows[] = [$badge, $script->name, $this->shorten($script->formatForDisplay(), 80)];
        }

        $table = new Table($output);
        $table->setHeaders(['', 'Script', 'Definition (preview)']);
        $table->setRows($rows);
        $table->render();

        $io->writeln('');
        $io->comment('* = favourite. Use favourite add <name> / favourite remove <name>');

        return Command::SUCCESS;
    }

    private function shorten(string $text, int $max): string
    {
        $lines = explode("\n", $text);
        $first = $lines[0];
        if (strlen($first) > $max) {
            return substr($first, 0, $max - 3) . '...';
        }

        if (count($lines) > 1) {
            return $first . ' ...';
        }

        return $first;
    }
}
