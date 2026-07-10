<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Interactive;

use Devkit\ComposerCommands\AutoloadEditor;
use Devkit\ComposerCommands\AutoloadEntry;
use Devkit\ComposerCommands\ComposerCli;
use Devkit\ComposerCommands\ComposerJsonBackup;
use Devkit\ComposerCommands\ComposerJsonBackupRepository;
use Devkit\ComposerCommands\ComposerJsonStore;
use Devkit\ComposerCommands\ConfigEditor;
use Devkit\ComposerCommands\ConfigEntry;
use Devkit\ComposerCommands\ConfigOption;
use Devkit\ComposerCommands\ConfigOptionCatalog;
use Devkit\ComposerCommands\ConfigParseResult;
use Devkit\ComposerCommands\DependencyCatalog;
use Devkit\ComposerCommands\DependencyDefinition;
use Devkit\ComposerCommands\FavouritesRepository;
use Devkit\ComposerCommands\FilesystemPathMatch;
use Devkit\ComposerCommands\FilesystemPathSearch;
use Devkit\ComposerCommands\InstalledPackage;
use Devkit\ComposerCommands\InstalledPackageCatalog;
use Devkit\ComposerCommands\PackageValidator;
use Devkit\ComposerCommands\PackagistSearch;
use Devkit\ComposerCommands\PackagistSearchPage;
use Devkit\ComposerCommands\PackagistVersionOption;
use Devkit\ComposerCommands\RepositoryEditor;
use Devkit\ComposerCommands\RepositoryEntry;
use Devkit\ComposerCommands\ScriptCatalog;
use Devkit\ComposerCommands\ScriptDefinition;
use Devkit\ComposerCommands\ScriptRunner;
use InvalidArgumentException;
use JsonException;
use RuntimeException;
use Symfony\Component\Console\Command\Command;

/**
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 * @SuppressWarnings("PHPMD.TooManyMethods")
 * @SuppressWarnings("PHPMD.ExcessiveParameterList")
 * @SuppressWarnings("PHPMD.LongVariable")
 * @SuppressWarnings("PHPMD.ExcessiveClassLength")
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 * @SuppressWarnings("PHPMD.ElseExpression")
 */
final readonly class InteractiveManager
{
    public function __construct(
        private TerminalUi $ui,
        private PromptBridge $prompts,
        private ComposerJsonStore $store,
        private string $projectRoot,
        private ScriptRunner $runner,
        private ComposerCli $composerCli,
        private ?TuiSelector $tuiSelector = null,
        private ScriptCatalog $catalog = new ScriptCatalog(),
        private DependencyCatalog $dependencyCatalog = new DependencyCatalog(),
        private AutoloadEditor $autoloadEditor = new AutoloadEditor(),
        private ConfigEditor $configEditor = new ConfigEditor(),
        private ConfigOptionCatalog $configOptionCatalog = new ConfigOptionCatalog(),
        private RepositoryEditor $repositoryEditor = new RepositoryEditor(),
        private PackagistSearch $packagist = new PackagistSearch(),
        private PackageValidator $packageValidator = new PackageValidator(),
    ) {
    }

    public function run(): int
    {
        $this->ui->clearBreadcrumb();
        $projectHint = sprintf('Project: %s', $this->projectRoot);

        while (true) {
            if (! $this->tuiSelector instanceof TuiSelector) {
                $this->ui->showHeader('composer.json manager', $projectHint);
            }

            $choice = $this->chooseMenu('composer.json manager', $projectHint, [
                'Scripts',
                'Dependencies (require)',
                'Dev dependencies (require-dev)',
                'Autoload',
                'Autoload dev (autoload-dev)',
                'Config',
                'Repositories',
                'Backups',
                'Run a script',
                'Exit',
            ]);

            if ($choice === null || $choice === 'Exit') {
                $this->ui->io()->success('Bye.');

                return Command::SUCCESS;
            }

            match ($choice) {
                'Scripts' => $this->scriptsMenu(),
                'Dependencies (require)' => $this->dependenciesMenu(false),
                'Dev dependencies (require-dev)' => $this->dependenciesMenu(true),
                'Autoload' => $this->autoloadMenu(AutoloadEditor::SECTION_AUTOLOAD),
                'Autoload dev (autoload-dev)' => $this->autoloadMenu(AutoloadEditor::SECTION_AUTOLOAD_DEV),
                'Config' => $this->configMenu(),
                'Repositories' => $this->repositoriesMenu(),
                'Backups' => $this->backupsMenu(),
                'Run a script' => $this->runScriptInteractive(),
                default => null,
            };
        }
    }

    private function scriptsMenu(): void
    {
        $this->ui->pushBreadcrumb('Scripts');

        while (true) {
            $subtitle = sprintf('Project: %s', $this->projectRoot);
            if (! $this->tuiSelector instanceof TuiSelector) {
                $this->ui->showHeader('Scripts', $subtitle);
            }

            $this->renderScriptsTable();

            $choice = $this->chooseMenu('Scripts', $subtitle, [
                'Add script',
                'Edit script',
                'Remove script',
                'Toggle favourite',
                'Back',
            ]);

            if ($choice === null || $choice === 'Back') {
                break;
            }

            match ($choice) {
                'Add script' => $this->addScript(),
                'Edit script' => $this->editScript(),
                'Remove script' => $this->removeScript(),
                'Toggle favourite' => $this->toggleFavourite(),
                default => null,
            };
        }

        $this->ui->popBreadcrumb();
    }

    private function dependenciesMenu(bool $dev): void
    {
        $label = $dev ? 'Dev dependencies' : 'Dependencies';
        $this->ui->pushBreadcrumb($label);

        while (true) {
            $title = $dev ? 'Dev dependencies (require-dev)' : 'Dependencies (require)';
            $subtitle = sprintf('Project: %s', $this->projectRoot);
            if (! $this->tuiSelector instanceof TuiSelector) {
                $this->ui->showHeader($title, $subtitle);
            }

            $this->renderDependenciesTable($dev);

            $choice = $this->chooseMenu($title, $subtitle, [
                'Add package',
                'Remove package',
                'Back',
            ]);

            if ($choice === null || $choice === 'Back') {
                break;
            }

            match ($choice) {
                'Add package' => $this->addDependency($dev),
                'Remove package' => $this->removeDependency($dev),
                default => null,
            };
        }

        $this->ui->popBreadcrumb();
    }

    private function autoloadMenu(string $section): void
    {
        $breadcrumb = $section === AutoloadEditor::SECTION_AUTOLOAD_DEV ? 'Autoload dev' : 'Autoload';
        $title = $section === AutoloadEditor::SECTION_AUTOLOAD_DEV ? 'Autoload dev (autoload-dev)' : 'Autoload';
        $this->ui->pushBreadcrumb($breadcrumb);

        while (true) {
            $subtitle = sprintf('Project: %s', $this->projectRoot);
            if (! $this->tuiSelector instanceof TuiSelector) {
                $this->ui->showHeader($title, $subtitle);
            }

            $this->renderAutoloadTable($section);

            $choice = $this->chooseMenu($title, $subtitle, [
                'Add PSR-4 mapping',
                'Add classmap / files path',
                'Edit entry',
                'Remove entry',
                'Back',
            ]);

            if ($choice === null || $choice === 'Back') {
                break;
            }

            match ($choice) {
                'Add PSR-4 mapping' => $this->addAutoloadPsr4($section),
                'Add classmap / files path' => $this->addAutoloadPath($section),
                'Edit entry' => $this->editAutoloadEntry($section),
                'Remove entry' => $this->removeAutoloadEntry($section),
                default => null,
            };
        }

        $this->ui->popBreadcrumb();
    }

    private function configMenu(): void
    {
        $this->ui->pushBreadcrumb('Config');

        while (true) {
            $subtitle = sprintf('Project: %s', $this->projectRoot);
            if (! $this->tuiSelector instanceof TuiSelector) {
                $this->ui->showHeader('Config', $subtitle);
            }

            $this->renderConfigTable();

            $choice = $this->chooseMenu('Config', $subtitle, [
                'Add config key',
                'Edit config key',
                'Remove config key',
                'Back',
            ]);

            if ($choice === null || $choice === 'Back') {
                break;
            }

            match ($choice) {
                'Add config key' => $this->addConfigEntry(),
                'Edit config key' => $this->editConfigEntry(),
                'Remove config key' => $this->removeConfigEntry(),
                default => null,
            };
        }

        $this->ui->popBreadcrumb();
    }

    private function repositoriesMenu(): void
    {
        $this->ui->pushBreadcrumb('Repositories');

        while (true) {
            $subtitle = sprintf('Project: %s', $this->projectRoot);
            if (! $this->tuiSelector instanceof TuiSelector) {
                $this->ui->showHeader('Repositories', $subtitle);
            }

            $this->renderRepositoriesTable();

            $choice = $this->chooseMenu('Repositories', $subtitle, [
                'Add repository',
                'Remove repository',
                'Back',
            ]);

            if ($choice === null || $choice === 'Back') {
                break;
            }

            match ($choice) {
                'Add repository' => $this->addRepository(),
                'Remove repository' => $this->removeRepository(),
                default => null,
            };
        }

        $this->ui->popBreadcrumb();
    }

    private function backupsMenu(): void
    {
        $this->ui->pushBreadcrumb('Backups');
        $repo = new ComposerJsonBackupRepository($this->store->getPath());

        while (true) {
            $subtitle = sprintf('Project: %s', $this->projectRoot);
            if (! $this->tuiSelector instanceof TuiSelector) {
                $this->ui->showHeader('Backups', $subtitle);
            }

            $this->renderBackupsTable($repo);

            $choice = $this->chooseMenu('Backups', $subtitle, [
                'Create backup now',
                'Restore from backup',
                'Delete backup',
                'Back',
            ]);

            if ($choice === null || $choice === 'Back') {
                break;
            }

            match ($choice) {
                'Create backup now' => $this->createBackup($repo),
                'Restore from backup' => $this->restoreBackup($repo),
                'Delete backup' => $this->deleteBackup($repo),
                default => null,
            };
        }

        $this->ui->popBreadcrumb();
    }

    private function renderBackupsTable(ComposerJsonBackupRepository $repo): void
    {
        $backups = $repo->listBackups();
        if ($backups === []) {
            $this->ui->io()->warning('No backups yet. Create one before making risky changes.');

            return;
        }

        $rows = array_map(
            static fn (ComposerJsonBackup $backup): array => [
                $backup->id,
                $backup->label(),
                sprintf('%d bytes', $backup->sizeBytes),
            ],
            $backups
        );

        $this->ui->table(['File', 'Created', 'Size'], $rows);
    }

    private function createBackup(ComposerJsonBackupRepository $repo): void
    {
        $note = $this->prompts->ask('Create backup', 'Optional note (leave blank for none)');

        try {
            $backup = $repo->createBackup(
                $note !== null && trim($note) !== '' ? trim($note) : null
            );
        } catch (RuntimeException $runtimeException) {
            $this->ui->io()->error($runtimeException->getMessage());

            return;
        }

        $this->ui->io()->success(sprintf('Backup saved: %s', $backup->label()));
    }

    private function restoreBackup(ComposerJsonBackupRepository $repo): void
    {
        $backups = $repo->listBackups();
        if ($backups === []) {
            $this->ui->io()->warning('No backups to restore.');

            return;
        }

        $backup = $this->pickBackup($backups, 'Which backup do you want to restore?');
        if (! $backup instanceof ComposerJsonBackup) {
            return;
        }

        if (
            ! $this->prompts->confirm(
                'Restore backup',
                sprintf('Restore composer.json from "%s"?', $backup->label())
            )
        ) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $backupCurrent = $this->prompts->confirm(
            'Restore backup',
            'Back up current composer.json before restoring?',
            true,
        );

        try {
            $repo->restore($backup->id, $backupCurrent);
        } catch (RuntimeException | InvalidArgumentException $exception) {
            $this->ui->io()->error($exception->getMessage());

            return;
        }

        $this->ui->io()->success(sprintf('Restored composer.json from %s.', $backup->label()));

        if ($backupCurrent) {
            $this->ui->io()->writeln('Current composer.json was saved as a backup before restore.');
        }

        $this->runComposerUpdate(
            'composer update failed. composer.json was restored; run composer update manually.'
        );
    }

    private function deleteBackup(ComposerJsonBackupRepository $repo): void
    {
        $backups = $repo->listBackups();
        if ($backups === []) {
            $this->ui->io()->warning('No backups to delete.');

            return;
        }

        $backup = $this->pickBackup($backups, 'Which backup do you want to delete?');
        if (! $backup instanceof ComposerJsonBackup) {
            return;
        }

        if (! $this->prompts->confirm('Delete backup', sprintf('Delete backup "%s"?', $backup->label()))) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        try {
            $repo->delete($backup->id);
        } catch (RuntimeException | InvalidArgumentException $exception) {
            $this->ui->io()->error($exception->getMessage());

            return;
        }

        $this->ui->io()->success(sprintf('Deleted backup %s.', $backup->label()));
    }

    /**
     * @param list<ComposerJsonBackup> $backups
     */
    private function pickBackup(array $backups, string $question): ?ComposerJsonBackup
    {
        $labels = array_map(static fn (ComposerJsonBackup $backup): string => $backup->label(), $backups);
        $picked = $this->chooseMenu($question, $this->projectRoot, $labels, allowBack: true);
        if ($picked === null) {
            return null;
        }

        foreach ($backups as $backup) {
            if ($backup->label() === $picked) {
                return $backup;
            }
        }

        return $backups[0];
    }

    private function renderRepositoriesTable(): void
    {
        $entries = $this->repositoryEditor->entries($this->store->read());
        if ($entries === []) {
            $this->ui->io()->warning('No repositories defined.');

            return;
        }

        $rows = array_map(
            static fn (RepositoryEntry $entry): array => [$entry->type, $entry->url],
            $entries
        );

        $this->ui->table(['Type', 'URL'], $rows);
    }

    private function addRepository(): void
    {
        $type = $this->chooseMenu(
            'Repository type',
            'path, vcs, or composer',
            ['path', 'vcs', 'composer'],
            allowBack: true,
        );
        if ($type === null || $type === 'Back') {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $url = match ($type) {
            'path' => $this->askPathRepositoryUrl(),
            default => $this->askRepositoryUrl($type),
        };

        $preview = sprintf("type: %s\nurl: %s", $type, $url);
        if (! $this->prompts->preview('Add repository', $preview)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        try {
            $data = $this->repositoryEditor->add($this->store->read(), $type, $url, $this->projectRoot);
        } catch (InvalidArgumentException $invalidArgumentException) {
            $this->ui->io()->error($invalidArgumentException->getMessage());

            return;
        }

        $this->persist($data);
        $this->ui->io()->success('Repository added.');
    }

    private function askRepositoryUrl(string $type): string
    {
        while (true) {
            $input = $this->prompts->ask('Add repository', $this->repositoryEditor->promptLabel($type));
            $url = trim($input ?? '');
            $validation = $this->repositoryEditor->validate($type, $url, $this->projectRoot);
            if (! $validation->valid) {
                $this->ui->io()->error($validation->message);

                continue;
            }

            return $url;
        }
    }

    private function askPathRepositoryUrl(): string
    {
        while (true) {
            $input = $this->prompts->ask(
                'Add repository',
                'Repository path or search term (e.g. ../my-package or devkit)',
            );
            $url = trim($input ?? '');
            if ($url === '') {
                $this->ui->io()->error('Repository path cannot be empty.');

                continue;
            }

            if (FilesystemPathSearch::looksLikePathInput($url)) {
                $validation = $this->repositoryEditor->validate('path', $url, $this->projectRoot);
                if ($validation->valid) {
                    return $url;
                }

                $this->ui->io()->error($validation->message);

                continue;
            }

            $picked = $this->pickPathFromFilesystemSearch($url);
            if ($picked !== null) {
                return $picked;
            }
        }
    }

    private function pickPathFromFilesystemSearch(string $term): ?string
    {
        $search = new FilesystemPathSearch();

        while (true) {
            $this->ui->io()->writeln(sprintf('Searching for "%s"…', $term));
            $matches = $search->search($this->projectRoot, $term);

            if ($matches === []) {
                $this->ui->io()->error('No matching directories found.');

                return null;
            }

            $this->renderFilesystemPathResults($matches);

            $labels = array_map(
                static fn (FilesystemPathMatch $match): string => $match->relativePath,
                $matches,
            );
            $labels[] = 'Search again';

            $picked = $this->chooseMenu(
                'Select a directory',
                $this->projectRoot,
                $labels,
                allowBack: true,
                renderList: false,
                prompt: 'Pick one (enter # from the table above)',
            );

            if ($picked === null || $picked === 'Back') {
                return null;
            }

            if ($picked === 'Search again') {
                $newTerm = $this->prompts->ask('Search filesystem', 'Search term');
                if ($newTerm === null || trim($newTerm) === '') {
                    $this->ui->io()->warning('Cancelled.');

                    return null;
                }

                $term = trim($newTerm);

                continue;
            }

            foreach ($matches as $match) {
                if ($match->relativePath === $picked) {
                    return $match->relativePath;
                }
            }
        }
    }

    /**
     * @param list<FilesystemPathMatch> $matches
     */
    private function renderFilesystemPathResults(array $matches): void
    {
        $rows = [];
        foreach ($matches as $index => $match) {
            $rows[] = [
                (string) ($index + 1),
                $match->relativePath,
                $match->hasComposerJson ? 'yes' : '—',
                $match->absolutePath,
            ];
        }

        $this->ui->table(['#', 'Path', 'composer.json', 'Location'], $rows);
    }

    private function removeRepository(): void
    {
        $entries = $this->repositoryEditor->entries($this->store->read());
        if ($entries === []) {
            $this->ui->io()->warning('No repositories to remove.');

            return;
        }

        $entry = $this->pickRepositoryEntry($entries, 'Which repository do you want to remove?');
        if (! $entry instanceof RepositoryEntry) {
            return;
        }

        if (! $this->prompts->confirm('Remove repository', sprintf('Remove "%s"?', $entry->label()))) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        try {
            $data = $this->repositoryEditor->remove($this->store->read(), $entry);
        } catch (InvalidArgumentException $invalidArgumentException) {
            $this->ui->io()->error($invalidArgumentException->getMessage());

            return;
        }

        $this->persist($data);
        $this->ui->io()->success('Repository removed.');
    }

    private function renderScriptsTable(): void
    {
        $data = $this->store->read();
        $scripts = $this->catalog->fromComposerData($data);
        $favourites = $this->favourites()->getFavouriteNames();
        $favSet = array_flip($favourites);

        if ($scripts === []) {
            $this->ui->io()->warning('No scripts defined yet.');

            return;
        }

        usort($scripts, function ($a, $b) use ($favSet): int {
            $af = isset($favSet[$a->name]) ? 0 : 1;
            $bf = isset($favSet[$b->name]) ? 0 : 1;
            if ($af !== $bf) {
                return $af <=> $bf;
            }

            return strcasecmp($a->name, $b->name);
        });

        $rows = [];
        foreach ($scripts as $script) {
            $badge = isset($favSet[$script->name]) ? '*' : ' ';
            $rows[] = [$badge, $script->name, $this->shorten($script->formatForDisplay(), 72)];
        }

        $this->ui->table(['', 'Script', 'Definition'], $rows);
    }

    private function renderDependenciesTable(bool $dev): void
    {
        $data = $this->store->read();
        $packages = $dev
            ? $this->dependencyCatalog->requireDevPackages($data)
            : $this->dependencyCatalog->requirePackages($data);

        if ($packages === []) {
            $this->ui->io()->warning('No packages in this section.');

            return;
        }

        $rows = array_map(
            static fn (DependencyDefinition $pkg): array => [$pkg->name, $pkg->constraint],
            $packages
        );

        $this->ui->table(['Package', 'Constraint'], $rows);
    }

    private function renderAutoloadTable(string $section): void
    {
        $entries = $this->autoloadEditor->entries($this->store->read(), $section);
        if ($entries === []) {
            $this->ui->io()->warning('No autoload entries defined.');

            return;
        }

        $rows = array_map(
            static fn (AutoloadEntry $e): array => [$e->type, $e->key, $e->value],
            $entries
        );

        $this->ui->table(['Type', 'Key', 'Path / value'], $rows);
    }

    private function renderConfigTable(): void
    {
        $entries = $this->configEditor->entries($this->store->read());
        if ($entries === []) {
            $this->ui->io()->warning('No config entries defined.');

            return;
        }

        $rows = array_map(
            static fn (ConfigEntry $e): array => [$e->key, $e->preview()],
            $entries
        );

        $this->ui->table(['Key', 'Value (preview)'], $rows);
    }

    private function addScript(): void
    {
        while (true) {
            $name = $this->prompts->ask('Add script', 'Script name');
            if ($name === null || trim($name) === '') {
                $this->ui->io()->warning('Cancelled.');

                return;
            }

            $name = trim($name);
            if (! ScriptCatalog::isValidScriptName($name)) {
                $this->ui->io()->error('Invalid script name (use letters, digits, ._:- only).');
                continue;
            }

            $data = $this->store->read();
            $scripts = $data['scripts'] ?? [];
            if (is_array($scripts) && isset($scripts[$name])) {
                $this->ui->io()->error(sprintf('Script "%s" already exists.', $name));
                continue;
            }

            break;
        }

        $lines = [];
        while (true) {
            $draft = $this->prompts->ask('Add script', 'Enter command line');
            if ($draft === null || trim($draft) === '') {
                if ($lines === []) {
                    $this->ui->io()->warning('Cancelled.');

                    return;
                }

                break;
            }

            $confirmed = $this->confirmScriptLineDraft(trim($draft));
            if ($confirmed === null) {
                if ($lines === []) {
                    $this->ui->io()->text('Cancelled.');

                    return;
                }

                break;
            }

            $lines[] = $confirmed;

            if (! $this->prompts->confirm('Add script', 'Add another line?', false)) {
                break;
            }
        }

        $def = new ScriptDefinition($name, $lines);

        if (count($lines) > 1 && ! $this->prompts->preview('Add script', $def->formatForDisplay())) {
            $this->ui->io()->text('Cancelled.');
            return;
        }

        $data = $this->store->read();
        $scripts = $data['scripts'] ?? [];
        if (! is_array($scripts)) {
            $scripts = [];
        }

        $scripts[$name] = $def->toComposerValue();
        $data['scripts'] = $scripts;
        $this->persist($data);
        $this->ui->io()->success(sprintf('Added script "%s".', $name));
    }

    private function editScript(): void
    {
        $data = $this->store->read();
        $scriptsList = $this->catalog->fromComposerData($data);
        if ($scriptsList === []) {
            $this->ui->io()->warning('No scripts to edit.');

            return;
        }

        $name = $this->pickScriptName($scriptsList, 'Which script do you want to edit?');
        if ($name === null) {
            return;
        }

        $current = ScriptCatalog::findByName($scriptsList, $name);
        if (!$current instanceof \Devkit\ComposerCommands\ScriptDefinition) {
            return;
        }

        $updatedLines = $this->manageScriptLines($name, $current->lines);
        if ($updatedLines === null) {
            return;
        }

        $def = new ScriptDefinition($name, $updatedLines);
        if (! $this->prompts->preview('Update script', $def->formatForDisplay())) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $scripts = $data['scripts'] ?? [];
        if (! is_array($scripts)) {
            $scripts = [];
        }

        $scripts[$name] = $def->toComposerValue();
        $data['scripts'] = $scripts;
        $this->persist($data);
        $this->ui->io()->success(sprintf('Updated script "%s".', $name));
    }

    private function removeScript(): void
    {
        $data = $this->store->read();
        $scriptsList = $this->catalog->fromComposerData($data);
        if ($scriptsList === []) {
            $this->ui->io()->warning('No scripts to remove.');

            return;
        }

        $name = $this->pickScriptName($scriptsList, 'Which script do you want to remove?');
        if ($name === null) {
            return;
        }

        if (
            ! $this->prompts->confirm('Remove script', sprintf(
                'Remove script "%s"? Backup: composer.json.bak',
                $name
            ))
        ) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $scripts = $data['scripts'] ?? [];
        if (! is_array($scripts)) {
            $scripts = [];
        }

        unset($scripts[$name]);
        $data['scripts'] = $scripts;
        $this->persist($data);

        $fav = $this->favourites();
        if ($fav->isFavourite($name)) {
            $fav->remove($name);
        }

        $this->ui->io()->success(sprintf('Removed script "%s".', $name));
    }

    private function toggleFavourite(): void
    {
        $data = $this->store->read();
        $scriptsList = $this->catalog->fromComposerData($data);
        if ($scriptsList === []) {
            $this->ui->io()->warning('No scripts available.');

            return;
        }

        $name = $this->pickScriptName($scriptsList, 'Toggle favourite for which script?');
        if ($name === null) {
            return;
        }

        $fav = $this->favourites();
        $this->store->backup();

        if ($fav->isFavourite($name)) {
            $fav->remove($name);
            $this->ui->io()->success(sprintf('Removed favourite "%s".', $name));

            return;
        }

        $fav->add($name);
        $this->ui->io()->success(sprintf('Marked "%s" as favourite.', $name));
    }

    private function addDependency(bool $dev): void
    {
        $term = $this->prompts->ask('Add package', 'Package name (vendor/pkg) or search term');
        if ($term === null || trim($term) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $term = trim($term);
        $termValidation = $this->packageValidator->validatePackageOrSearchTerm($term);
        if (! $termValidation->valid) {
            $this->ui->io()->error($termValidation->message);

            return;
        }

        if (PackagistSearch::looksLikePackageName($term)) {
            $packageInfo = $this->packagist->lookup($term) ?? [
                'name' => $term,
                'description' => '',
                'url' => PackagistSearch::packageUrl($term),
                'installs' => 0,
                'stars' => 0,
            ];
        } else {
            $packageInfo = $this->pickPackageFromPackagistSearch($term);
            if ($packageInfo === null) {
                return;
            }
        }

        $package = $packageInfo['name'];

        $constraint = $this->pickVersionConstraint($package);
        if ($constraint === null) {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $constraintValidation = $this->packageValidator->validateConstraint($constraint);
        if (! $constraintValidation->valid) {
            $this->ui->io()->error($constraintValidation->message);

            return;
        }

        $section = $dev ? 'require-dev' : 'require';
        $summary = $this->formatPackagePreviewSummary($packageInfo, $section, $constraint);

        if (! $this->prompts->preview('Add package', $summary)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $this->ui->io()->writeln('Running composer require…');

        try {
            $exit = $this->composerCli->require($package, $constraint, $dev);
        } catch (RuntimeException $runtimeException) {
            $this->ui->io()->error($runtimeException->getMessage());

            return;
        }

        if ($exit === 0) {
            $this->ui->io()->success(sprintf('Added %s.', $package));

            return;
        }

        $this->ui->io()->error('composer require failed.');
    }

    private function pickVersionConstraint(string $package): ?string
    {
        $options = $this->packagist->versions($package);
        if ($options === []) {
            return $this->askCustomVersionConstraint('Version constraint (Packagist lookup unavailable)');
        }

        while (true) {
            $this->renderVersionOptionsTable($options, showPickerExtras: true);

            $labels = array_map(
                static fn (PackagistVersionOption $option): string => $option->menuLabel(),
                $options,
            );
            $labels[] = 'Any version (*)';
            $labels[] = 'Custom constraint';

            $picked = $this->chooseMenu(
                'Version constraint',
                $package,
                $labels,
                allowBack: true,
                renderList: false,
                prompt: 'Pick one (enter # from the table above)',
            );
            if ($picked === null || $picked === 'Back') {
                return null;
            }

            if ($picked === 'Any version (*)') {
                return '*';
            }

            if ($picked === 'Custom constraint') {
                return $this->askCustomVersionConstraint('Custom version constraint');
            }

            foreach ($options as $option) {
                if ($option->menuLabel() === $picked) {
                    return $option->constraint;
                }
            }
        }
    }

    private function askCustomVersionConstraint(string $prompt): string
    {
        $constraint = $this->prompts->ask('Add package', $prompt, '*') ?? '*';
        $constraint = trim($constraint);

        return $constraint === '' ? '*' : $constraint;
    }

    /**
     * @param list<PackagistVersionOption> $options
     */
    private function renderVersionOptionsTable(array $options, bool $showPickerExtras = false): void
    {
        $rows = [];
        foreach ($options as $index => $option) {
            $released = $option->releasedAt !== null && $option->releasedAt !== ''
                ? substr((string) $option->releasedAt, 0, 10)
                : '—';

            $rows[] = [
                (string) ($index + 1),
                $option->version,
                $option->constraint,
                $released,
            ];
        }

        if ($showPickerExtras) {
            $next = count($rows) + 1;
            $rows[] = [(string) $next, '—', 'Any version (*)', '—'];
            $rows[] = [(string) ($next + 1), '—', 'Custom constraint', '—'];
            $rows[] = [(string) ($next + 2), '—', 'Back', '—'];
        }

        $this->ui->table(['#', 'Version', 'Suggested constraint', 'Released'], $rows);
    }

    private function removeDependency(bool $dev): void
    {
        $data = $this->store->read();
        $packages = $dev
            ? $this->dependencyCatalog->requireDevPackages($data)
            : $this->dependencyCatalog->requirePackages($data);

        if ($packages === []) {
            $section = $dev ? 'require-dev' : 'require';
            $this->ui->io()->error(sprintf('No packages in %s to remove.', $section));

            return;
        }

        $names = array_map(static fn (DependencyDefinition $p): string => $p->name, $packages);
        $package = $this->chooseMenu(
            'Remove package',
            $dev ? 'require-dev' : 'require',
            $names,
            allowBack: true,
        );
        if ($package === null || $package === 'Back') {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        if (
            ! $this->prompts->confirm('Remove package', sprintf(
                'Remove "%s" from %s?',
                $package,
                $dev ? 'require-dev' : 'require'
            ))
        ) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $this->ui->io()->writeln('Running composer remove…');

        try {
            $exit = $this->composerCli->remove($package, $dev);
        } catch (RuntimeException $runtimeException) {
            $this->ui->io()->error($runtimeException->getMessage());

            return;
        }

        if ($exit === 0) {
            $this->ui->io()->success(sprintf('Removed %s.', $package));

            return;
        }

        $this->ui->io()->error('composer remove failed.');
    }

    private function addAutoloadPsr4(string $section): void
    {
        $namespace = $this->prompts->ask('Add PSR-4 mapping', 'PSR-4 namespace (e.g. App\\)');
        $path = $this->prompts->ask('Add PSR-4 mapping', 'Directory path (e.g. src/)');
        if ($namespace === null || $path === null || trim($path) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $preview = sprintf("%s\npsr-4\n%s → %s", $section, rtrim($namespace, '\\') . '\\', trim($path));
        if (! $this->prompts->preview('Add autoload mapping', $preview)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $data = $this->autoloadEditor->addPsr4($this->store->read(), $namespace, $path, $section);
        $this->persist($data);
        $this->ui->io()->success('Autoload mapping added.');
    }

    private function addAutoloadPath(string $section): void
    {
        $type = $this->chooseMenu(
            'Autoload list type',
            $section,
            ['classmap', 'files', 'exclude-from-classmap'],
            allowBack: true,
        );
        if ($type === null || $type === 'Back') {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $path = $this->prompts->ask('Add autoload path', 'Path');
        if ($path === null || trim($path) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $preview = sprintf("%s\n%s\n%s", $section, $type, trim($path));
        if (! $this->prompts->preview('Add autoload path', $preview)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        try {
            $data = $this->autoloadEditor->addPathEntry($this->store->read(), $type, $path, $section);
        } catch (InvalidArgumentException $invalidArgumentException) {
            $this->ui->io()->error($invalidArgumentException->getMessage());

            return;
        }

        $this->persist($data);
        $this->ui->io()->success('Autoload path added.');
    }

    private function editAutoloadEntry(string $section): void
    {
        $entries = $this->autoloadEditor->entries($this->store->read(), $section);
        if ($entries === []) {
            $this->ui->io()->warning('No autoload entries to edit.');

            return;
        }

        $entry = $this->pickAutoloadEntry($entries, 'Which entry do you want to edit?');
        if (! $entry instanceof AutoloadEntry) {
            return;
        }

        $this->ui->io()->block($entry->label());

        $prompt = $entry->type === 'psr-4' || $entry->type === 'psr-0'
            ? 'New directory path'
            : 'New path';
        $newValue = $this->prompts->ask('Edit autoload entry', $prompt, $entry->value);
        if ($newValue === null || trim($newValue) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        if (! $this->prompts->preview('Update autoload entry', $entry->label() . ' → ' . trim($newValue))) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $data = $this->autoloadEditor->updateEntry($this->store->read(), $entry, $newValue);
        $this->persist($data);
        $this->ui->io()->success('Autoload entry updated.');
    }

    private function removeAutoloadEntry(string $section): void
    {
        $entries = $this->autoloadEditor->entries($this->store->read(), $section);
        if ($entries === []) {
            $this->ui->io()->warning('No autoload entries to remove.');

            return;
        }

        $entry = $this->pickAutoloadEntry($entries, 'Which entry do you want to remove?');
        if (! $entry instanceof AutoloadEntry) {
            return;
        }

        $question = sprintf('Remove autoload entry "%s"?', $entry->label());
        if (! $this->prompts->confirm('Remove autoload entry', $question)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $data = $this->autoloadEditor->removeEntry($this->store->read(), $entry);
        $this->persist($data);
        $this->ui->io()->success('Autoload entry removed.');
    }

    private function addConfigEntry(): void
    {
        $key = $this->pickConfigKeyToAdd();
        if ($key === null) {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $parsed = $this->promptAndParseConfigValue('Add config key', $key);
        if (!$parsed instanceof \Devkit\ComposerCommands\ConfigParseResult) {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $value = $parsed->value;

        $preview = sprintf('%s = %s', $key, $this->configEditor->formatValue($value));
        if (! $this->prompts->preview('Add config entry', $preview)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        try {
            $data = $this->configEditor->set($this->store->read(), $key, $value);
        } catch (InvalidArgumentException $invalidArgumentException) {
            $this->ui->io()->error($invalidArgumentException->getMessage());

            return;
        }

        $this->persist($data);
        $this->ui->io()->success(sprintf('Config key "%s" added.', $key));
    }

    private function pickConfigKeyToAdd(): ?string
    {
        $existing = array_map(
            static fn (ConfigEntry $entry): string => $entry->key,
            $this->configEditor->entries($this->store->read()),
        );
        $options = $this->configOptionCatalog->availableOptions($existing);

        if ($options === []) {
            return $this->promptCustomConfigKey();
        }

        while (true) {
            $this->renderConfigOptionsTable($options, showPickerExtras: true);

            $labels = array_map(
                static fn (ConfigOption $option): string => $option->menuLabel(),
                $options,
            );
            $labels[] = 'Custom config key';

            $picked = $this->chooseMenu(
                'Add config key',
                'Choose a common Composer setting or enter your own',
                $labels,
                allowBack: true,
                renderList: false,
            );
            if ($picked === null || $picked === 'Back') {
                return null;
            }

            if ($picked === 'Custom config key') {
                return $this->promptCustomConfigKey();
            }

            foreach ($options as $option) {
                if ($option->menuLabel() === $picked) {
                    return $option->key;
                }
            }
        }
    }

    private function promptCustomConfigKey(): ?string
    {
        $key = $this->prompts->ask('Add config key', 'Config key (e.g. sort-packages)');
        if ($key === null || trim($key) === '') {
            return null;
        }

        return trim($key);
    }

    private function promptAndParseConfigValue(
        string $action,
        string $key,
        ?string $initialRaw = null,
        bool $showPresetHelp = true,
    ): ?ConfigParseResult {
        $option = $this->configOptionCatalog->find($key);

        if ($key === 'allow-plugins') {
            return $this->pickAllowPluginsConfig(
                $option,
                $showPresetHelp,
                $this->parseAllowPluginsInitialState($initialRaw),
            );
        }

        if ($option instanceof ConfigOption && $option->hasFixedChoices()) {
            return $this->pickConfigChoiceValue($option, $showPresetHelp);
        }

        while (true) {
            if ($showPresetHelp && $option instanceof ConfigOption) {
                $this->ui->io()->block($option->description);
                $this->ui->io()->writeln($option->valueHint());
            } elseif ($option instanceof ConfigOption) {
                $this->ui->io()->writeln($option->valueHint());
            } else {
                $this->ui->io()->writeln(
                    'Value: true/false, number, string, or JSON object/array (e.g. {"foo": true}).'
                );
            }

            $default = $initialRaw ?? $option?->suggestedDefault;
            $raw = $this->prompts->ask($action, 'Value', $default);
            if ($raw === null) {
                return null;
            }

            $raw = trim($raw);
            if ($raw === '' && is_string($default) && trim($default) !== '') {
                $raw = trim($default);
            }

            if ($raw === '') {
                $this->ui->io()->warning('Value cannot be empty.');

                continue;
            }

            $initialRaw = null;

            try {
                $result = $this->configEditor->parseForKey($key, $raw);
            } catch (JsonException) {
                $this->ui->io()->error('Invalid JSON. Use double quotes, e.g. {"vendor/package": true}');

                continue;
            } catch (InvalidArgumentException $invalidArgumentException) {
                $this->ui->io()->error($invalidArgumentException->getMessage());

                continue;
            }

            if ($result->adjustments !== []) {
                $this->ui->io()->section('Auto-fixed');
                foreach ($result->adjustments as $adjustment) {
                    $this->ui->io()->writeln(' • ' . $adjustment);
                }
            }

            return $result;
        }
    }

    private function pickConfigChoiceValue(
        ConfigOption $option,
        bool $showPresetHelp,
    ): ?ConfigParseResult {
        while (true) {
            if ($showPresetHelp) {
                $this->ui->io()->block($option->description);
            }

            $picked = $this->pickFromTable(
                title: $option->key,
                subtitle: 'Pick a value',
                choices: $option->selectableChoices(),
            );
            if ($picked === null) {
                return null;
            }

            try {
                return $this->configEditor->parseForKey($option->key, $picked);
            } catch (JsonException) {
                $this->ui->io()->error('Invalid JSON value.');

                continue;
            } catch (InvalidArgumentException $invalidArgumentException) {
                $this->ui->io()->error($invalidArgumentException->getMessage());

                continue;
            }
        }
    }

    /**
     * @param array<string, bool> $working
     */
    private function pickAllowPluginsConfig(
        ?ConfigOption $option,
        bool $showPresetHelp,
        array $working = [],
    ): ?ConfigParseResult {
        $showPresetHelpOnce = $showPresetHelp;
        $catalog = new InstalledPackageCatalog($this->projectRoot);

        while (true) {
            if ($showPresetHelpOnce && $option instanceof ConfigOption) {
                $this->ui->io()->block($option->description);
                $this->ui->io()->writeln($option->valueHint());
                $showPresetHelpOnce = false;
            }

            $packages = $this->packagesForAllowPluginsPicker($catalog, $working);

            if ($packages === []) {
                $this->ui->io()->warning(
                    'No installed packages found. Run composer install first, or add a package by name.'
                );

                $added = $this->addCustomAllowPluginPackage($working);
                if ($added === null) {
                    return null;
                }

                if ($working === []) {
                    continue;
                }

                try {
                    return $this->finalizeAllowPluginsWorking($working);
                } catch (InvalidArgumentException $invalidArgumentException) {
                    $this->ui->io()->error($invalidArgumentException->getMessage());
                }

                continue;
            }

            $this->renderInstalledPackagesForAllowPlugins($packages, $working);

            $labels = array_map(static fn (InstalledPackage $package): string => $package->name, $packages);
            $labels[] = 'Custom package name';
            $labels[] = 'Done';

            $picked = $this->chooseMenu(
                'allow-plugins',
                'Pick a package to allow or block, or choose Done',
                $labels,
                allowBack: true,
                renderList: false,
                prompt: 'Pick one (enter # from the table above)',
            );

            if ($picked === null || $picked === 'Back') {
                return null;
            }

            if ($picked === 'Done') {
                if ($working === []) {
                    $this->ui->io()->warning('Select at least one plugin package or cancel.');

                    continue;
                }

                try {
                    return $this->finalizeAllowPluginsWorking($working);
                } catch (InvalidArgumentException $invalidArgumentException) {
                    $this->ui->io()->error($invalidArgumentException->getMessage());
                }

                continue;
            }

            if ($picked === 'Custom package name') {
                if ($this->addCustomAllowPluginPackage($working) === null) {
                    continue;
                }

                continue;
            }

            $allowed = $this->pickFromTable(
                title: $picked,
                subtitle: 'Allow this plugin?',
                choices: ['true', 'false'],
            );
            if ($allowed === null) {
                continue;
            }

            $working[$picked] = $allowed === 'true';
        }
    }

    /**
     * @param array<string, bool> $working
     *
     * @return list<InstalledPackage>
     */
    private function packagesForAllowPluginsPicker(InstalledPackageCatalog $catalog, array $working): array
    {
        $byName = [];
        foreach ($catalog->packages() as $package) {
            $byName[$package->name] = $package;
        }

        foreach (array_keys($working) as $name) {
            if (! isset($byName[$name])) {
                $byName[$name] = new InstalledPackage($name, '—', '—');
            }
        }

        $merged = array_values($byName);
        usort(
            $merged,
            static function (InstalledPackage $left, InstalledPackage $right): int {
                $plugin = (int) $right->isPlugin() <=> (int) $left->isPlugin();
                if ($plugin !== 0) {
                    return $plugin;
                }

                return strcasecmp($left->name, $right->name);
            },
        );

        return $merged;
    }

    /**
     * @param list<InstalledPackage> $packages
     * @param array<string, bool>    $working
     */
    private function renderInstalledPackagesForAllowPlugins(array $packages, array $working): void
    {
        $rows = [];
        foreach ($packages as $index => $package) {
            $rows[] = [
                (string) ($index + 1),
                $package->name,
                $package->type,
                $package->version,
                $this->allowPluginStatus($working, $package->name),
            ];
        }

        $this->ui->table(['#', 'Package', 'Type', 'Version', 'Status'], $rows);
    }

    /**
     * @param array<string, bool> $working
     */
    private function allowPluginStatus(array $working, string $packageName): string
    {
        if (! array_key_exists($packageName, $working)) {
            return 'not set';
        }

        return $working[$packageName] ? 'allowed' : 'blocked';
    }

    /**
     * @param array<string, bool> $working
     */
    private function addCustomAllowPluginPackage(array &$working): ?bool
    {
        $name = $this->prompts->ask('allow-plugins', 'Package name (vendor/package)');
        if ($name === null) {
            return null;
        }

        $name = trim($name);
        if ($name === '' || ! PackagistSearch::looksLikePackageName($name)) {
            $this->ui->io()->error('Invalid package name. Use vendor/package format.');

            return null;
        }

        $allowed = $this->pickFromTable(
            title: $name,
            subtitle: 'Allow this plugin?',
            choices: ['true', 'false'],
        );
        if ($allowed === null) {
            return null;
        }

        $working[$name] = $allowed === 'true';

        return true;
    }

    /**
     * @param array<string, bool> $working
     */
    private function finalizeAllowPluginsWorking(array $working): ConfigParseResult
    {
        return $this->configEditor->parseForKey(
            'allow-plugins',
            json_encode($working, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, bool>
     */
    private function parseAllowPluginsInitialState(?string $initialRaw): array
    {
        if ($initialRaw === null || trim($initialRaw) === '') {
            return [];
        }

        try {
            $parsed = $this->configEditor->parseForKey('allow-plugins', $initialRaw);
            if (! is_array($parsed->value)) {
                return [];
            }

            $state = [];
            foreach ($parsed->value as $package => $allowed) {
                if (is_string($package) && is_bool($allowed)) {
                    $state[$package] = $allowed;
                }
            }

            return $state;
        } catch (JsonException | InvalidArgumentException) {
            return [];
        }
    }

    /**
     * @param list<string> $choices
     */
    private function pickFromTable(string $title, string $subtitle, array $choices): ?string
    {
        $this->renderNumberedChoiceTable($choices, includeBack: true);

        $picked = $this->chooseMenu(
            $title,
            $subtitle,
            $choices,
            allowBack: true,
            renderList: false,
            prompt: 'Pick one (enter # from the table above)',
        );

        if ($picked === null || $picked === 'Back') {
            return null;
        }

        return $picked;
    }

    /**
     * @param list<string> $choices
     */
    private function renderNumberedChoiceTable(array $choices, bool $includeBack = false): void
    {
        $rows = [];
        foreach ($choices as $index => $choice) {
            $rows[] = [(string) ($index + 1), $choice];
        }

        if ($includeBack) {
            $rows[] = [(string) (count($rows) + 1), 'Back'];
        }

        $this->ui->table(['#', 'Value'], $rows);
    }

    /**
     * @param list<ConfigOption> $options
     */
    private function renderConfigOptionsTable(array $options, bool $showPickerExtras = false): void
    {
        $rows = [];
        foreach ($options as $index => $option) {
            $rows[] = [
                (string) ($index + 1),
                $option->key,
                $option->shortDescription(),
                $option->suggestedDefault,
            ];
        }

        if ($showPickerExtras) {
            $next = count($rows) + 1;
            $rows[] = [(string) $next, '—', 'Custom config key', '—'];
            $rows[] = [(string) ($next + 1), '—', 'Back', '—'];
        }

        $this->ui->table(['#', 'Key', 'Description', 'Example value'], $rows);
    }

    private function editConfigEntry(): void
    {
        $entries = $this->configEditor->entries($this->store->read());
        if ($entries === []) {
            $this->ui->io()->warning('No config entries to edit.');

            return;
        }

        $entry = $this->pickConfigEntry($entries, 'Which config key do you want to edit?');
        if (! $entry instanceof ConfigEntry) {
            return;
        }

        $option = $this->configOptionCatalog->find($entry->key);
        if ($option instanceof ConfigOption) {
            $this->ui->io()->block($option->description);
        }

        $this->ui->io()->writeln('Current value:');
        $this->ui->io()->block($this->configEditor->formatValue($entry->value));

        $parsed = $this->promptAndParseConfigValue(
            'Edit config key',
            $entry->key,
            $this->configEditor->formatValue($entry->value),
            showPresetHelp: false,
        );
        if (!$parsed instanceof \Devkit\ComposerCommands\ConfigParseResult) {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $value = $parsed->value;

        $preview = sprintf('%s = %s', $entry->key, $this->configEditor->formatValue($value));
        if (! $this->prompts->preview('Update config entry', $preview)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $data = $this->configEditor->set($this->store->read(), $entry->key, $value);
        $this->persist($data);
        $this->ui->io()->success(sprintf('Updated config key "%s".', $entry->key));
    }

    private function removeConfigEntry(): void
    {
        $entries = $this->configEditor->entries($this->store->read());
        if ($entries === []) {
            $this->ui->io()->warning('No config entries to remove.');

            return;
        }

        $entry = $this->pickConfigEntry($entries, 'Which config key do you want to remove?');
        if (! $entry instanceof ConfigEntry) {
            return;
        }

        if (! $this->prompts->confirm('Remove config key', sprintf('Remove config key "%s"?', $entry->key))) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $data = $this->configEditor->remove($this->store->read(), $entry->key);
        $this->persist($data);
        $this->ui->io()->success(sprintf('Removed config key "%s".', $entry->key));
    }

    private function runScriptInteractive(): void
    {
        $scripts = $this->catalog->fromComposerData($this->store->read());
        if ($scripts === []) {
            $this->ui->io()->warning('No scripts to run.');

            return;
        }

        $names = array_map(static fn ($s): string => $s->name, $scripts);
        $name = $this->chooseMenu('Run script', $this->projectRoot, $names, allowBack: true);
        if ($name === null || $name === 'Back') {
            return;
        }

        $this->ui->io()->writeln(sprintf('Running <info>%s</info>…', $name));
        $exit = $this->runner->runScript($name);
        if ($exit !== 0) {
            $this->ui->io()->warning(sprintf('Script exited with code %d.', $exit));
        }
    }

    /**
     * @param list<string> $lines
     *
     * @return list<string>|null
     */
    private function manageScriptLines(string $name, array $lines): ?array
    {
        $working = $lines;

        while (true) {
            $this->ui->section('Manage script lines');
            $this->renderScriptLinesTable($working);

            $choice = $this->chooseMenu('Manage script lines', $name, [
                'Edit line',
                'Remove line',
                'Add line',
                'Save changes',
                'Back',
            ]);

            if ($choice === null || $choice === 'Back') {
                return null;
            }

            if ($choice === 'Save changes') {
                return $working;
            }

            match ($choice) {
                'Edit line' => $this->editScriptLine($working),
                'Remove line' => $this->removeScriptLine($working),
                'Add line' => $this->appendScriptLine($working),
                default => null,
            };
        }
    }

    /**
     * @param list<string> $lines
     */
    private function renderScriptLinesTable(array $lines): void
    {
        if ($lines === []) {
            $this->ui->io()->warning('No lines defined yet.');

            return;
        }

        $rows = [];
        foreach ($lines as $index => $line) {
            $rows[] = [(string) ($index + 1), $this->shorten($line, 72)];
        }

        $this->ui->table(['#', 'Command'], $rows);
    }

    /**
     * @param list<string> $lines
     */
    private function editScriptLine(array &$lines): void
    {
        if ($lines === []) {
            $this->ui->io()->warning('No lines to edit.');

            return;
        }

        $labels = [];
        foreach ($lines as $index => $line) {
            $labels[] = sprintf('%d: %s', $index + 1, $line);
        }

        $picked = $this->chooseMenu('Edit line', 'Select a line', $labels, allowBack: true);
        if ($picked === null) {
            return;
        }

        $index = array_search($picked, $labels, true);
        if ($index === false) {
            return;
        }

        $draft = $this->prompts->ask('Edit line', 'Updated command', $lines[$index] ?? '');
        if ($draft === null || trim($draft) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $confirmed = $this->confirmScriptLineDraft(trim($draft));
        if ($confirmed === null) {
            return;
        }

        $updated = $lines;
        $updated[$index] = $confirmed;
        $lines = array_values($updated);
    }

    /**
     * @param list<string> $lines
     */
    private function removeScriptLine(array &$lines): void
    {
        if ($lines === []) {
            $this->ui->io()->warning('No lines to remove.');

            return;
        }

        $labels = array_map(
            static fn (int $index, string $line): string => sprintf('%d: %s', $index + 1, $line),
            array_keys($lines),
            $lines
        );
        $picked = $this->chooseMenu('Remove line', 'Select a line', $labels, allowBack: true);
        if ($picked === null) {
            return;
        }

        $index = array_search($picked, $labels, true);
        if ($index === false) {
            return;
        }

        if (
            ! $this->prompts->confirm(
                'Remove line',
                sprintf('Remove line %d?', $index + 1)
            )
        ) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        array_splice($lines, $index, 1);
    }

    /**
     * @param list<string> $lines
     */
    private function appendScriptLine(array &$lines): void
    {
        $draft = $this->prompts->ask('Add line', 'Enter command line');
        if ($draft === null || trim($draft) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $confirmed = $this->confirmScriptLineDraft(trim($draft));
        if ($confirmed === null) {
            return;
        }

        $lines[] = $confirmed;
    }

    private function confirmScriptLineDraft(string $draft): ?string
    {
        while (true) {
            $this->ui->io()->block($draft);

            $choice = $this->chooseMenu('Confirm line', 'Use this command line?', [
                'Yes, use this line',
                'No, edit again',
                'Back',
            ]);

            if ($choice === null || $choice === 'Back') {
                return null;
            }

            if ($choice === 'Yes, use this line') {
                return $draft;
            }

            $draftInput = $this->prompts->ask('Edit line', 'Updated command', $draft);
            if ($draftInput === null || trim($draftInput) === '') {
                $this->ui->io()->warning('Cancelled.');

                return null;
            }

            $draft = trim($draftInput);
        }
    }

    /**
     * @param list<string> $choices
     */
    private function chooseMenu(
        string $title,
        string $subtitle,
        array $choices,
        bool $allowBack = false,
        bool $renderList = true,
        ?string $prompt = null,
    ): ?string {
        if ($allowBack) {
            $choices = [...$choices, 'Back'];
        }

        if ($this->tuiSelector instanceof TuiSelector) {
            return $this->tuiSelector->chooseFromLabels($title, $subtitle, $choices);
        }

        return $this->ui->choice($prompt ?? 'Choose an action', $choices, null, null, $renderList);
    }

    /**
     * @param list<ScriptDefinition> $scripts
     */
    private function pickScriptName(array $scripts, string $question): ?string
    {
        $names = array_map(static fn (ScriptDefinition $s): string => $s->name, $scripts);
        $picked = $this->chooseMenu($question, $this->projectRoot, $names, allowBack: true);
        if ($picked === null || $picked === 'Back') {
            return null;
        }

        return $picked;
    }

    /**
     * @param list<AutoloadEntry> $entries
     */
    private function pickAutoloadEntry(array $entries, string $question): ?AutoloadEntry
    {
        $labels = array_map(
            static fn (AutoloadEntry $e): string => sprintf('[%s] %s', $e->type, $e->label()),
            $entries
        );
        $picked = $this->chooseMenu($question, $this->projectRoot, $labels, allowBack: true);
        if ($picked === null || $picked === 'Back') {
            return null;
        }

        $index = array_search($picked, $labels, true);

        return $entries[$index !== false ? $index : 0];
    }

    /**
     * @param list<ConfigEntry> $entries
     */
    private function pickConfigEntry(array $entries, string $question): ?ConfigEntry
    {
        $keys = array_map(static fn (ConfigEntry $e): string => $e->key, $entries);
        $picked = $this->chooseMenu($question, $this->projectRoot, $keys, allowBack: true);
        if ($picked === null || $picked === 'Back') {
            return null;
        }

        foreach ($entries as $entry) {
            if ($entry->key === $picked) {
                return $entry;
            }
        }

        return $entries[0];
    }

    /**
     * @param list<RepositoryEntry> $entries
     */
    private function pickRepositoryEntry(array $entries, string $question): ?RepositoryEntry
    {
        $labels = array_map(
            static fn (RepositoryEntry $entry): string => $entry->label(),
            $entries
        );
        $picked = $this->chooseMenu($question, $this->projectRoot, $labels, allowBack: true);
        if ($picked === null || $picked === 'Back') {
            return null;
        }

        $index = array_search($picked, $labels, true);

        return $entries[$index !== false ? $index : 0];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function persist(array $data): void
    {
        $this->store->backup();
        $this->store->write($data);
    }

    private function runComposerUpdate(string $failureWarning): void
    {
        $this->ui->io()->writeln('Running composer update…');

        try {
            $exit = $this->composerCli->update();
        } catch (RuntimeException $runtimeException) {
            $this->ui->io()->error($runtimeException->getMessage());

            return;
        }

        if ($exit !== 0) {
            $this->ui->io()->warning($failureWarning);

            return;
        }

        $this->ui->io()->success('composer update completed.');
    }

    private function favourites(): FavouritesRepository
    {
        return new FavouritesRepository($this->store);
    }

    /**
     * @return array{name: string, description: string, url: string, installs: int, stars: int}|null
     */
    private function pickPackageFromPackagistSearch(string $term): ?array
    {
        $pageNum = 1;
        $perPage = 15;

        while (true) {
            $this->ui->io()->writeln(sprintf('Searching Packagist for "%s"', $term));
            $page = $this->packagist->search($term, $perPage, $pageNum);

            if ($page->results === []) {
                $this->ui->io()->error('No packages found on Packagist for that search term.');

                return null;
            }

            while (true) {
                $this->renderPackageSearchResults($page);

                $choices = $this->packageSearchMenuChoices($page);
                $picked = $this->chooseMenu(
                    'Select a package',
                    sprintf('Page %d of %d', $page->page, $page->totalPages()),
                    $choices,
                );

                if ($picked === null || $picked === 'Exit results') {
                    return null;
                }

                if ($picked === 'Search again') {
                    $newTerm = $this->prompts->ask('Search Packagist', 'Search term');
                    if ($newTerm === null || trim($newTerm) === '') {
                        $this->ui->io()->warning('Cancelled.');

                        return null;
                    }

                    $validation = $this->packageValidator->validateSearchTerm(trim($newTerm));
                    if (! $validation->valid) {
                        $this->ui->io()->error($validation->message);

                        return null;
                    }

                    $term = trim($newTerm);
                    $pageNum = 1;
                    break;
                }

                if ($picked === 'Next page') {
                    $pageNum++;
                    $page = $this->packagist->search($term, $perPage, $pageNum);
                    if ($page->results === []) {
                        $pageNum--;
                    }

                    continue;
                }

                if ($picked === 'Previous page') {
                    $pageNum = max(1, $pageNum - 1);
                    $page = $this->packagist->search($term, $perPage, $pageNum);

                    continue;
                }

                foreach ($page->results as $row) {
                    if ($row['name'] === $picked) {
                        return $row;
                    }
                }
            }
        }
    }

    private function renderPackageSearchResults(PackagistSearchPage $page): void
    {
        $this->ui->io()->writeln(sprintf('Page %d of %d', $page->page, $page->totalPages()));

        $rows = [];
        foreach ($page->results as $row) {
            $description = trim($row['description']);
            $rows[] = [
                $this->ui->formatHyperlink($row['url'], $row['name']),
                $description !== '' ? $this->shortenText($description, 72) : '—',
                (string) $row['installs'],
                (string) $row['stars'],
                $this->ui->formatPackagistViewLink($row['url']),
            ];
        }

        $this->ui->table(['Package', 'Description', 'Installs', 'Stars', 'Packagist'], $rows);
    }

    /**
     * @return list<string>
     */
    private function packageSearchMenuChoices(PackagistSearchPage $page): array
    {
        $choices = array_map(static fn (array $row): string => $row['name'], $page->results);

        if ($page->hasNextPage) {
            $choices[] = 'Next page';
        }

        if ($page->hasPreviousPage()) {
            $choices[] = 'Previous page';
        }

        $choices[] = 'Search again';
        $choices[] = 'Exit results';

        return $choices;
    }

    /**
     * @param array{name: string, description: string, url: string, installs?: int, stars?: int} $packageInfo
     */
    private function formatPackagePreviewSummary(array $packageInfo, string $section, string $constraint): string
    {
        $lines = [
            $packageInfo['name'],
            'Packagist: ' . $packageInfo['url'],
        ];

        $description = trim($packageInfo['description']);
        if ($description !== '') {
            $lines[] = 'Description: ' . $description;
        }

        $lines[] = sprintf('%s: %s', $section, $constraint);

        return implode("\n", $lines);
    }

    private function shorten(string $text, int $max): string
    {
        return $this->shortenText($text, $max);
    }

    private function shortenText(string $text, int $max): string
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
