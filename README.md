# modular-commands

Make **any third-party Artisan command** aware of [`internachi/modular`](https://github.com/InterNACHI/modular) modules, without forking the vendor package.

It wraps vendor commands with the traits from [`internachi/modularize`](https://github.com/InterNACHI/modularize). After wrapping, `php artisan make:data UserData --module=billing` writes `app-modules/billing/src/Data/UserData.php` with the module namespace.

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- `internachi/modular` 3.x

## Installation

```bash
composer require konanyhin/modular-commands
```

## Usage

Register the commands you want to modularize in a service provider:

```php
use Konanyhin\ModularCommands\Facades\ModularCommand;

public function boot(): void
{
    ModularCommand::register('make:data');

    // or several at once
    ModularCommand::register(['make:data', 'make:view-model', 'make:action']);
}
```

### What `--module` does

- **Generator commands** (`Illuminate\Console\GeneratorCommand`) write into the module. The module mirrors the application layout, so namespaces and paths stay in step:

  | Without `--module` | With `--module=billing` |
  | --- | --- |
  | `app/Data/UserData.php` | `app-modules/billing/src/Data/UserData.php` |
  | `tests/Browser/LoginTest.php` | `app-modules/billing/tests/Browser/LoginTest.php` |
  | `resources/views/pages/index.blade.php` | `app-modules/billing/resources/views/pages/index.blade.php` |

- **Other commands** get the `--module` option and a `module()` method, as described in [`internachi/modularize`](https://github.com/InterNACHI/modularize#usage). The option changes nothing unless the command reads it.

When a generator calls another generator that has no `--module` option, the nested one runs without it and prints a warning. Register both to generate everything in the module.

`final` commands are supported by extending a cached, non-final copy of their source. Wrappers and copies live in `storage/framework/cache/modular-commands`.

### Laravel's own generators

`internachi/modular` covers most `make:*` commands. Register the remaining ones with one call:

```php
ModularCommand::registerLaravelDefaults()->register('make:data');
```

This adds `make:class`, `make:config`, `make:enum`, `make:interface`, `make:job-middleware`, `make:scope`, `make:trait` and `make:view`. Those that your Laravel version does not have are ignored, also in strict mode.

### Missing commands

A registered command that does not exist is skipped, so a command from a dev dependency does not break Artisan after `composer install --no-dev`. In the `local` environment a warning is logged. To throw an exception instead, use strict mode:

```php
ModularCommand::strict()->register('make:data');
```

## Testing

```bash
composer test              # unit and feature tests
composer test:coverage     # with a 90% minimum
composer test:integration  # with 20 real packages
composer lint              # Pint, Rector, Larastan (max)
```

## Contributing

All changes go through pull requests that use scoped [conventional commits](https://www.conventionalcommits.org/). Tests are written first. See [AGENTS.md](AGENTS.md).

## License

MIT. See [LICENSE.md](LICENSE.md).
