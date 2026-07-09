<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Interactive;

/**
 * Routes prompts to symfony/tui when available, otherwise Symfony Console.
 *
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 */
final readonly class PromptBridge
{
    public function __construct(
        private TerminalUi $ui,
        private ?TuiSelector $tui = null,
    ) {
    }

    public function ask(string $action, string $question, ?string $default = null): ?string
    {
        if ($this->tui instanceof TuiSelector) {
            return $this->tui->ask($this->title($action), $question, $default);
        }

        return $this->ui->ask($question, $default);
    }

    public function confirm(string $action, string $question, bool $default = false): bool
    {
        if ($this->tui instanceof TuiSelector) {
            return $this->tui->confirm($this->title($action), $question, $default);
        }

        return $this->ui->confirm($question, $default);
    }

    public function preview(string $action, string $body): bool
    {
        if ($this->tui instanceof TuiSelector) {
            return $this->tui->preview($this->title($action), $body);
        }

        return $this->ui->preview($action, $body);
    }

    /**
     * @param list<string>|null $initialLines
     *
     * @return list<string>|null
     */
    public function askLines(string $action, string $subtitle, ?array $initialLines = null): ?array
    {
        if ($this->tui instanceof TuiSelector) {
            $initial = $initialLines !== null ? implode("\n", $initialLines) : null;

            return $this->tui->askLines($this->title($action), $subtitle, $initial);
        }

        $this->ui->io()->writeln($subtitle);
        $lines = [];
        while (true) {
            $line = $this->ui->ask('Line');
            if ($line === null || trim($line) === '') {
                break;
            }

            $lines[] = $line;
        }

        return $lines;
    }

    private function title(string $action): string
    {
        $trail = $this->ui->breadcrumbTrail();

        return $trail !== '' ? $trail . ' › ' . $action : $action;
    }
}
