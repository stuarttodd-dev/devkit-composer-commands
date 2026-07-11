<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

use Composer\InstalledVersions;
use Devkit\ComposerCommands\Command\AddScriptCommand;
use Devkit\ComposerCommands\Command\EditScriptCommand;
use Devkit\ComposerCommands\Command\FavouriteCommand;
use Devkit\ComposerCommands\Command\GuideCommand;
use Devkit\ComposerCommands\Command\ListScriptsCommand;
use Devkit\ComposerCommands\Command\ManageCommand;
use Devkit\ComposerCommands\Command\RemoveScriptCommand;
use Devkit\ComposerCommands\Command\RunScriptCommand;
use Devkit\ComposerCommands\TerminalDetector;
use Symfony\Component\Console\Application as BaseApplication;
use Symfony\Component\Console\Command\ListCommand;

final class DevkitApplication extends BaseApplication
{
    public function __construct()
    {
        $name = 'devkit-composer-manager';
        $version = $this->detectVersion();
        parent::__construct($name, $version);

        $this->addCommands([
            new ListScriptsCommand(),
            new RunScriptCommand(),
            new FavouriteCommand(),
            new AddScriptCommand(),
            new EditScriptCommand(),
            new RemoveScriptCommand(),
            new ManageCommand(),
            new GuideCommand(),
        ]);

        $default = TerminalDetector::isInteractiveStdin() ? 'manage' : 'list';
        $this->setDefaultCommand($default);
    }

    /**
     * @return list<\Symfony\Component\Console\Command\Command>
     */
    #[\Override]
    protected function getDefaultCommands(): array
    {
        $commands = parent::getDefaultCommands();

        $commands = array_values(array_filter(
            $commands,
            static fn (\Symfony\Component\Console\Command\Command $command): bool => ! $command instanceof ListCommand
        ));

        $listAppCommands = new ListCommand();
        $listAppCommands->setName('list-commands');
        $listAppCommands->setDescription(
            'List devkit-composer-manager CLI subcommands (not Composer project scripts)'
        );

        $commands[] = $listAppCommands;

        return $commands;
    }

    private function detectVersion(): string
    {
        if (! class_exists(InstalledVersions::class)) {
            return '1.0.0';
        }

        try {
            $v = InstalledVersions::getPrettyVersion('devkit/composer-manager');
            if ($v !== null && $v !== '') {
                return $v;
            }

            $v = InstalledVersions::getPrettyVersion('devkit/composer-ui');
            if ($v !== null && $v !== '') {
                return $v;
            }

            $v = InstalledVersions::getPrettyVersion('devkit/composer-commands');
            if ($v !== null && $v !== '') {
                return $v;
            }
        } catch (\Throwable) {
            // InstalledVersions may not know devkit/composer-manager when running outside Composer metadata.
        }

        return '1.0.0';
    }
}
