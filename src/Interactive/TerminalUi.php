<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Interactive;

use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Terminal;

/**
 * @SuppressWarnings("PHPMD.TooManyPublicMethods")
 * @SuppressWarnings("PHPMD.ShortMethodName")
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 */
final class TerminalUi
{
    /** @var list<string> */
    private array $breadcrumb = [];

    public function __construct(
        private readonly SymfonyStyle $io,
        private readonly OutputInterface $output,
    ) {
    }

    public function io(): SymfonyStyle
    {
        return $this->io;
    }

    public function output(): OutputInterface
    {
        return $this->output;
    }

    public function pushBreadcrumb(string ...$segments): void
    {
        foreach ($segments as $segment) {
            $this->breadcrumb[] = $segment;
        }
    }

    public function popBreadcrumb(): void
    {
        array_pop($this->breadcrumb);
    }

    public function clearBreadcrumb(): void
    {
        $this->breadcrumb = [];
    }

    public function breadcrumbTrail(): string
    {
        return implode(' › ', $this->breadcrumb);
    }

    public function clearScreen(): void
    {
        if (! $this->output->isDecorated()) {
            return;
        }

        $this->output->write("\033[2J\033[H");
    }

    public function showHeader(string $title, string $subtitle = ''): void
    {
        $this->clearScreen();
        $this->io->title($title);

        if ($this->breadcrumb !== []) {
            $this->io->writeln(sprintf(
                '<comment>%s</comment>',
                implode(' › ', $this->breadcrumb)
            ));
            $this->io->newLine();
        }

        if ($subtitle !== '') {
            $this->io->writeln($subtitle);
            $this->io->newLine();
        }
    }

    public function section(string $title): void
    {
        $this->io->section($title);
    }

    /**
     * @param list<array<int|string, string>> $rows
     * @param list<string>                  $headers
     */
    public function table(array $headers, array $rows): void
    {
        if ($rows === []) {
            $this->io->warning('Nothing to show.');

            return;
        }

        $table = new Table($this->output);
        $table->setHeaders($headers);
        $table->setRows($rows);
        $table->setStyle('box');
        $table->render();

        $this->io->newLine();
    }

    /**
     * @param list<string> $choices
     */
    public function choice(string $question, array $choices, ?string $default = null): string
    {
        $this->renderChoiceList($choices);

        $q = new ChoiceQuestion($question, $choices, $default);
        $q->setErrorMessage('"%s" is not a valid choice.');

        $answer = $this->io->askQuestion($q);

        return is_string($answer) ? $answer : $choices[0];
    }

    public function confirm(string $question, bool $default = false): bool
    {
        $q = new ConfirmationQuestion($question . ($default ? ' [Y/n] ' : ' [y/N] '), $default);

        return (bool) $this->io->askQuestion($q);
    }

    public function ask(string $question, ?string $default = null): ?string
    {
        $answer = $this->io->ask($question, $default);

        return is_string($answer) ? $answer : null;
    }

    public function preview(string $title, string $body): bool
    {
        $this->section($title);
        $this->io->block($body);

        return $this->confirm('Apply this change?');
    }

    public function pause(string $message = 'Press Enter to continue…'): void
    {
        $this->io->newLine();
        $this->ask($message, '');
    }

    public function terminalWidth(): int
    {
        return (new Terminal())->getWidth();
    }

    /**
     * @param list<string> $choices
     */
    private function renderChoiceList(array $choices): void
    {
        $rows = [];
        foreach ($choices as $index => $label) {
            $rows[] = [sprintf('%2d', $index + 1), $label];
        }

        $this->table(['#', 'Option'], $rows);
    }
}
