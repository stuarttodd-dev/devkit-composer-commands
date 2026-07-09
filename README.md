# devkit-composer-commands

A small CLI that makes Composer scripts and dependencies easier to **see**, **search**, **run**, and **maintain**. It finds the nearest `composer.json` (walking up from the current directory), lists scripts with optional filtering, runs them via `composer run-script`, stores **favourites** under `extra.devkit-composer-commands.favourites`, and can **add** / **edit** / **remove** script entries and packages. Before changing `composer.json` directly, it writes `composer.json.bak` next to it.

**Main entry point:** In a **TTY terminal**, running the binary with no arguments opens **`manage`** — a full-screen-style interactive UI for scripts, dependencies, autoload, and config. Without a TTY (CI, pipes), the default is **`list`** (script table).

## Quick test (this repo)

From the project root, after dependencies are installed:

```bash
composer install
php bin/devkit-composer-commands list
composer tests
```

You should see a table of script names and definitions, then **26 tests passed** from Pest.

**Interactive manager** (needs a real terminal, **PHP 8.4+**):

```bash
php bin/devkit-composer-commands          # TTY → opens manage (Symfony TUI)
php bin/devkit-composer-commands manage
composer commands:manage
```

In a TTY, menus, prompts, and script-line entry use **[symfony/tui](https://symfony.com/doc/current/tui.html)** — full-screen lists, text input, and a multi-line editor (Ctrl+Enter to submit). Composer command output still uses the console between TUI screens.

Without TUI (non-TTY tests), the same flow uses numbered console menus via `TerminalUi`.

**Main menu sections**

| Section | Actions |
|---------|---------|
| Scripts | Add, edit, remove, toggle favourite (with preview + confirm) |
| Dependencies / Dev deps | Add (Packagist search or `vendor/pkg`), remove via `composer require` / `remove` |
| Autoload | PSR-4 mappings, classmap/files paths — add, edit, remove |
| Autoload dev | Same for `autoload-dev` (tests, fixtures, etc.) |
| Config | Add, edit, remove keys (scalars or JSON values) |
| Repositories | Add or remove `path`, `vcs`, or `composer` repository entries |
| Run a script | Pick from list and execute |

**Non-interactive default** (CI, pipes): `php bin/devkit-composer-commands` runs **`list`** instead of `manage`.

**Optional one-liners**

```bash
php bin/devkit-composer-commands list --filter=tests
php bin/devkit-composer-commands guide
php bin/devkit-composer-commands help
php bin/devkit-composer-commands help run
```

**Interactive run** (script picker; needs a real terminal):

```bash
php bin/devkit-composer-commands run
```

**Run via Composer shortcuts** (same as `php bin/...` in this project):

```bash
composer commands:list
composer commands:list -- --filter=tests
composer commands:guide
composer commands:help
```

Use `--` before options when calling through `composer run-script` so Composer does not consume them. For the `commands:*` aliases, pass CLI flags after `--` as shown above.

**Another project** (no `cd` into it):

```bash
php bin/devkit-composer-commands list --dir=/path/to/other/php/project
```

---

## Full local setup

1. **Get the code and install dependencies**

   ```bash
   git clone https://github.com/<you>/devkit-composer-commands.git
   cd devkit-composer-commands
   composer install
   ```

   Or open the folder you already have and run `composer install` there.

2. **Automated tests**

   ```bash
   composer tests
   ```

3. **Docker (optional)**

   ```bash
   docker compose build
   docker compose run --rm app php bin/devkit-composer-commands list
   docker compose run --rm app composer tests
   ```

   The image is `php:8.4-cli` with Composer installed. The project is mounted at `/src`, so local edits are visible in the container. The default `CMD` runs `list` once; override the command as in the examples above.

4. **Use this package from another project** (before Packagist), add to that project’s `composer.json`:

   ```json
   {
     "repositories": [
       {
         "type": "path",
         "url": "../devkit-composer-commands"
       }
     ],
     "require": {
       "devkit/composer-commands": "*"
     }
   }
   ```

   Then `composer update devkit/composer-commands` and add the script aliases from the section below.

---

## Install (from Packagist, when published)

```bash
composer require devkit/composer-commands
```

## Wire Composer shortcuts (recommended)

Add to the **consumer** project’s `composer.json`:

```json
{
  "scripts": {
    "commands:list": "vendor/bin/devkit-composer-commands list",
    "commands:run": "vendor/bin/devkit-composer-commands run",
    "commands:favourite": "vendor/bin/devkit-composer-commands favourite",
    "commands:add": "vendor/bin/devkit-composer-commands add",
    "commands:edit": "vendor/bin/devkit-composer-commands edit",
    "commands:remove": "vendor/bin/devkit-composer-commands remove",
    "commands:manage": "vendor/bin/devkit-composer-commands manage",
    "commands:guide": "vendor/bin/devkit-composer-commands guide",
    "commands:help": "vendor/bin/devkit-composer-commands help",
    "commands:cli": "vendor/bin/devkit-composer-commands list-commands"
  }
}
```

In **this** repo, the same shortcuts use `@php bin/devkit-composer-commands …` so Composer invokes PHP on the checked-in binary. In a consuming project, `vendor/bin/devkit-composer-commands` is the usual entry point.

On Windows, `@php vendor/bin/devkit-composer-commands …` is a reliable alternative to the `.bat` shim.

## Commands reference

| Entry | What it does |
|--------|----------------|
| `composer commands:manage` | **Interactive hub** — scripts, dependencies, autoload, config (preview + confirm). |
| `php bin/devkit-composer-commands` | TTY → `manage`; non-TTY → `list`. |
| `composer commands:list` | Table of scripts; favourites show `*` in the first column. |
| `composer commands:list --filter=foo` | Case-insensitive substring on script names. |
| `composer commands:list -- --filter='/^test/' --regex` | PCRE filter (include delimiters in the pattern). Use `--` when invoked via `composer run-script` style. |
| `composer commands:run` | Interactive picker when no name is given. |
| `composer commands:run tests` | Runs the `tests` script via `composer run-script`. |
| `composer commands:favourite add tests` | Favourite an existing script name. |
| `composer commands:favourite remove tests` | Remove from favourites. |
| `composer commands:favourite list` | List favourite names. |
| `composer commands:add` | Add a script (`--name`, `--line` repeatable, or prompts). |
| `composer commands:edit` | Edit a script (`--line` or prompts). |
| `composer commands:remove` | Remove a script (`--force` skips confirmation). |
| `composer commands:cli` | Same as `list-commands` — this app’s CLI subcommands. |

Global option: **`--dir` / `-d`** — directory to start searching for `composer.json` (default: current working directory).

Help and discovery:

- **`list`** (default) — table of **Composer** scripts in the project; this name replaces Symfony’s built-in `list` for that purpose.
- **`list-commands`** — lists this binary’s **CLI** subcommands (`run`, `favourite`, `add`, …). Shorthand: `composer commands:cli` in this repo.
- `composer commands:help` or `vendor/bin/devkit-composer-commands help` — Symfony `help` (e.g. `help run` for options).
- `vendor/bin/devkit-composer-commands help list` — options for the **script** list command.
- `composer commands:guide` — wiring and workflow notes.

## Behaviour notes

- **Dependencies** — `manage` runs `composer require` / `composer remove` so `composer.lock` stays in sync; Packagist search when you enter a term instead of `vendor/package`.
- **Autoload / autoload-dev / config** — edited directly in `composer.json` with backup; config values accept `true`/`false`, numbers, strings, or JSON objects/arrays.
- **Symfony TUI** — filterable full-screen pickers in interactive mode (`symfony/tui` ^8.1).
- **Run** uses `php vendor/bin/composer run-script <name>` when that file exists, otherwise `composer` on your `PATH`.
- **Favourites** live in `extra.devkit-composer-commands.favourites`.
- Saving `composer.json` may normalise formatting (Composer’s JSON writer).

## Requirements

- PHP 8.4+
- Composer available for `run-script` (local `vendor/bin/composer` or global `composer`)
- Terminal with ANSI support recommended for `manage` (Symfony TUI)

## License

MIT
