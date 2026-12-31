# modular-commands

Make **any third-party Artisan command** aware of [`internachi/modular`](https://github.com/InterNACHI/modular) modules, without forking the vendor package.

It wraps vendor commands with the traits from [`internachi/modularize`](https://github.com/InterNACHI/modularize). After wrapping, `php artisan make:data UserData --module=billing` writes `app-modules/billing/src/Data/UserData.php` with the module namespace.

> **Status:** work in progress. The public API is described below and is being built through PRs.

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

- **Generator commands** (`Illuminate\Console\GeneratorCommand`) get `ModularizeGeneratorCommand`. Paths, namespaces and model qualification are rewritten to the module.
- **Other commands** get `Modularize`, which adds the `--module` option and resolves the module.

## Testing

```bash
composer test            # Pest
composer test:coverage   # with a 90% minimum
composer lint            # Pint, Rector, Larastan (max)
```

## Contributing

All changes go through pull requests that use scoped [conventional commits](https://www.conventionalcommits.org/). Tests are written first. See [AGENTS.md](AGENTS.md).

## License

MIT. See [LICENSE.md](LICENSE.md).
