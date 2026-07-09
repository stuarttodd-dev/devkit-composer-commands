<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Interactive;

use Devkit\ComposerCommands\AutoloadEditor;
use Devkit\ComposerCommands\AutoloadEntry;
use Devkit\ComposerCommands\ComposerCli;
use Devkit\ComposerCommands\ComposerJsonStore;
use Devkit\ComposerCommands\ConfigEditor;
use Devkit\ComposerCommands\ConfigEntry;
use Devkit\ComposerCommands\DependencyCatalog;
use Devkit\ComposerCommands\DependencyDefinition;
use Devkit\ComposerCommands\FavouritesRepository;
use Devkit\ComposerCommands\PackagistSearch;
use Devkit\ComposerCommands\RepositoryEditor;
use Devkit\ComposerCommands\RepositoryEntry;
use Devkit\ComposerCommands\ScriptCatalog;
use Devkit\ComposerCommands\ScriptDefinition;
use Devkit\ComposerCommands\ScriptRunner;
use InvalidArgumentException;
use JsonException;
use Symfony\Component\Console\Command\Command;

/**
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 * @SuppressWarnings("PHPMD.TooManyMethods")
 * @SuppressWarnings("PHPMD.ExcessiveParameterList")
 * @SuppressWarnings("PHPMD.LongVariable")
 * @SuppressWarnings("PHPMD.ExcessiveClassLength")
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
        private RepositoryEditor $repositoryEditor = new RepositoryEditor(),
        private PackagistSearch $packagist = new PackagistSearch(),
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
                'Back to main menu',
            ]);

            if ($choice === null || $choice === 'Back to main menu') {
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
                'Back to main menu',
            ]);

            if ($choice === null || $choice === 'Back to main menu') {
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
                'Back to main menu',
            ]);

            if ($choice === null || $choice === 'Back to main menu') {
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
                'Back to main menu',
            ]);

            if ($choice === null || $choice === 'Back to main menu') {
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
                'Back to main menu',
            ]);

            if ($choice === null || $choice === 'Back to main menu') {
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
        $type = $this->chooseMenu('Repository type', 'path, vcs, or composer', ['path', 'vcs', 'composer']);
        if ($type === null) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $url = $this->prompts->ask('Add repository', 'Repository URL');
        if ($url === null || trim($url) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $preview = sprintf("type: %s\nurl: %s", $type, trim($url));
        if (! $this->prompts->preview('Add repository', $preview)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        try {
            $data = $this->repositoryEditor->add($this->store->read(), $type, $url);
        } catch (InvalidArgumentException $invalidArgumentException) {
            $this->ui->io()->error($invalidArgumentException->getMessage());

            return;
        }

        $this->persist($data);
        $this->ui->io()->success('Repository added.');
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
        $name = $this->prompts->ask('Add script', 'Script name');
        if ($name === null || $name === '' || ! ScriptCatalog::isValidScriptName($name)) {
            $this->ui->io()->error('Invalid script name (use letters, digits, ._:- only).');

            return;
        }

        $data = $this->store->read();
        $scripts = $data['scripts'] ?? [];
        if (is_array($scripts) && isset($scripts[$name])) {
            $this->ui->io()->error(sprintf('Script "%s" already exists.', $name));

            return;
        }

        $lines = $this->askScriptLines('Add script', 'Enter command lines. Empty line to finish.');
        if ($lines === []) {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $def = new ScriptDefinition($name, $lines);
        if (! $this->prompts->preview('Add script', $def->formatForDisplay())) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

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

        $current = array_find($scriptsList, fn($script): bool => $script->name === $name);

        $this->ui->io()->writeln(sprintf('Current definition for <info>%s</info>:', $name));
        $this->ui->io()->block($current !== null ? $current->formatForDisplay() : '');

        $lines = $this->askScriptLines(
            'Update script',
            'Enter new command lines. Empty line to finish.',
            $current?->lines,
        );
        if ($lines === []) {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $def = new ScriptDefinition($name, $lines);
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
        $package = $term;

        if (! PackagistSearch::looksLikePackageName($term)) {
            $this->ui->io()->writeln('Searching Packagist…');
            $results = $this->packagist->search($term, 10);
            if ($results === []) {
                $this->ui->io()->error('No packages found.');

                return;
            }

            $labels = array_map(
                static fn (array $row): string => $row['name'] . ' — ' . self::shortenText($row['description'], 50),
                $results
            );
            $picked = $this->chooseMenu('Select a package', 'Packagist search results', $labels);
            if ($picked === null) {
                $this->ui->io()->text('Cancelled.');

                return;
            }

            $index = array_search($picked, $labels, true);
            $package = $results[$index !== false ? $index : 0]['name'];
        }

        $constraint = $this->prompts->ask('Add package', 'Version constraint', '*') ?? '*';
        $constraint = trim($constraint);

        $section = $dev ? 'require-dev' : 'require';
        $summary = sprintf("%s\n%s: %s", $package, $section, $constraint !== '' ? $constraint : '*');

        if (! $this->prompts->preview('Add package', $summary)) {
            $this->ui->io()->text('Cancelled.');

            return;
        }

        $this->ui->io()->writeln('Running composer require…');
        $exit = $this->composerCli->require($package, $constraint, $dev);
        if ($exit === 0) {
            $this->ui->io()->success(sprintf('Added %s.', $package));

            return;
        }

        $this->ui->io()->error('composer require failed.');
    }

    private function removeDependency(bool $dev): void
    {
        $data = $this->store->read();
        $packages = $dev
            ? $this->dependencyCatalog->requireDevPackages($data)
            : $this->dependencyCatalog->requirePackages($data);

        if ($packages === []) {
            $this->ui->io()->warning('No packages to remove.');

            return;
        }

        $names = array_map(static fn (DependencyDefinition $p): string => $p->name, $packages);
        $package = $this->chooseMenu(
            'Remove package',
            $dev ? 'require-dev' : 'require',
            $names
        );
        if ($package === null) {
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
        $exit = $this->composerCli->remove($package, $dev);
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
        $type = $this->chooseMenu('Autoload list type', $section, ['classmap', 'files', 'exclude-from-classmap']);
        if ($type === null) {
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
        $key = $this->prompts->ask('Add config key', 'Config key (e.g. sort-packages)');
        if ($key === null || trim($key) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        $this->ui->io()->writeln(
            'Value: true/false, number, string, or JSON object/array (e.g. {"foo": true})'
        );
        $raw = $this->prompts->ask('Add config key', 'Value');
        if ($raw === null || trim($raw) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        try {
            $value = $this->configEditor->parseValue($raw);
        } catch (JsonException) {
            $this->ui->io()->error('Invalid JSON value.');

            return;
        }

        $preview = sprintf("%s = %s", trim($key), $this->configEditor->formatValue($value));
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
        $this->ui->io()->success(sprintf('Config key "%s" added.', trim($key)));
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

        $this->ui->io()->block($this->configEditor->formatValue($entry->value));

        $raw = $this->prompts->ask('Edit config key', 'New value');
        if ($raw === null || trim($raw) === '') {
            $this->ui->io()->warning('Cancelled.');

            return;
        }

        try {
            $value = $this->configEditor->parseValue($raw);
        } catch (JsonException) {
            $this->ui->io()->error('Invalid JSON value.');

            return;
        }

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
        $name = $this->chooseMenu('Run script', $this->projectRoot, $names);
        if ($name === null) {
            return;
        }

        $this->ui->io()->writeln(sprintf('Running <info>%s</info>…', $name));
        $exit = $this->runner->runScript($name);
        if ($exit !== 0) {
            $this->ui->io()->warning(sprintf('Script exited with code %d.', $exit));
        }

        $this->ui->pause();
    }

    /**
     * @param list<string> $choices
     */
    private function chooseMenu(string $title, string $subtitle, array $choices): ?string
    {
        if ($this->tuiSelector instanceof TuiSelector) {
            return $this->tuiSelector->chooseFromLabels($title, $subtitle, $choices);
        }

        return $this->ui->choice('Choose an action', $choices);
    }

    /**
     * @param list<ScriptDefinition> $scripts
     */
    private function pickScriptName(array $scripts, string $question): ?string
    {
        $names = array_map(static fn (ScriptDefinition $s): string => $s->name, $scripts);

        return $this->chooseMenu($question, $this->projectRoot, $names);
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
        $picked = $this->chooseMenu($question, $this->projectRoot, $labels);
        if ($picked === null) {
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
        $picked = $this->chooseMenu($question, $this->projectRoot, $keys);
        if ($picked === null) {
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
        $picked = $this->chooseMenu($question, $this->projectRoot, $labels);
        if ($picked === null) {
            return null;
        }

        $index = array_search($picked, $labels, true);

        return $entries[$index !== false ? $index : 0];
    }

    /**
     * @param list<string>|null $initialLines
     *
     * @return list<string>
     */
    private function askScriptLines(string $action, string $prompt, ?array $initialLines = null): array
    {
        $lines = $this->prompts->askLines($action, $prompt, $initialLines);

        return $lines ?? [];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function persist(array $data): void
    {
        $this->store->backup();
        $this->store->write($data);
    }

    private function favourites(): FavouritesRepository
    {
        return new FavouritesRepository($this->store);
    }

    private function shorten(string $text, int $max): string
    {
        return self::shortenText($text, $max);
    }

    private static function shortenText(string $text, int $max): string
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
