# Modular Commands

Add a `--module` option to any third-party Artisan command, for Laravel apps built with [`internachi/modular`](https://github.com/InterNACHI/modular).

`internachi/modular` gives Laravel's own `make:*` commands a `--module` option. Commands from other packages don't have one, so their files end up in `app/`. Register such a command once:

```php
ModularCommand::register('make:data');
```

Now it can write into a module, with the right path and namespace:

```bash
php artisan make:data UserData --module=billing

# app-modules/billing/src/Data/UserData.php
# namespace Modules\Billing\Data;
```

You don't need to fork or change the other package. Without `--module`, the command works as before.

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- `internachi/modular` 3.x

## Installation

```bash
composer require konanyhin/modular-commands
```

## Usage

Register commands in the `boot()` method of a service provider, such as `AppServiceProvider`:

```php
use Konanyhin\ModularCommands\Facades\ModularCommand;

public function boot(): void
{
    ModularCommand::register(['make:data', 'make:action', 'make:export']);
}
```

To check that it worked, look for `--module` in the help of the command:

```bash
php artisan make:data --help
```

### Laravel's own generators

A few of Laravel's generators are not covered by `internachi/modular`. Add them all with one call:

```php
ModularCommand::registerLaravelDefaults();
```

This registers `make:class`, `make:config`, `make:enum`, `make:interface`, `make:job-middleware`, `make:scope`, `make:trait` and `make:view`. Any that your Laravel version doesn't have are ignored.

### Where files go

A module has the same layout as the app:

| Without `--module` | With `--module=billing` |
| --- | --- |
| `app/Data/UserData.php` | `app-modules/billing/src/Data/UserData.php` |
| `tests/Browser/LoginTest.php` | `app-modules/billing/tests/Browser/LoginTest.php` |
| `resources/views/pages/index.blade.php` | `app-modules/billing/resources/views/pages/index.blade.php` |

### Generators that call other generators

Some generators run another one, for example to create a test as well. Register both to put all files in the module. If the second one has no `--module` option, it writes to the app and prints a warning.

The `--test`, `--pest` and `--phpunit` options of a generator put the test in the module as well. A few generators write their test themselves, such as `lighthouse:query` of `nuwave/lighthouse`. That test stays in the app.

### Generators that also create a view

The view goes to the module too, and the generated class refers to it as `billing::...`. This works for generators that name their view in a `getView()` method, like Laravel's own `make:component`. For others, such as `make:widget` of `arrilot/laravel-widgets`, the view stays in the app. The class still finds it there.

### Generators that refer to classes of your app

Some generators write names such as `App\Models\Invoice` into the class they create. With `--module`, such a name is changed to the class of the module, like `Modules\Billing\Models\Invoice`. It stays as it is when only your app has the class, which is common for `App\Models\User`.

A class that doesn't exist yet is expected in the module, because some generators create it later.

Names of views in `view('...')` are changed too, if the module has the view.

> [!NOTE]
> Lines that a generator adds to files of your app are not changed. For example, `backpack:crud` adds a route to `routes/backpack/custom.php` that looks for the controller in `App\Http\Controllers\Admin`. Change the controller in that line to `'\Modules\Billing\Http\Controllers\Admin\InvoiceCrudController'`.

### Commands that are not generators

Files are redirected only for commands that extend Laravel's `GeneratorCommand`. Any other command accepts `--module` and gets the `module()` method of [`internachi/modularize`](https://github.com/InterNACHI/modularize#usage), but the option has no effect unless the command uses it. If the command ignores it, you get a warning:

```text
WARN  [make:setting] does not support --module, so the option had no effect.
```

Files that the command created are then in the app, not in the module.

### Missing commands

A registered command that doesn't exist is skipped. This way, commands from dev dependencies don't break Artisan after `composer install --no-dev`. In the `local` environment, a warning is logged.

To get an exception instead, turn on strict mode:

```php
ModularCommand::strict()->register('make:data');
```

### Read-only servers

The package writes the modified commands to `storage/framework/cache/modular-commands`. If it can't write there, all commands still work, but without `--module`. In the `local` environment, a warning is logged. In strict mode, you get an exception.

## Tested packages

The integration tests run against these packages. Other generators work the same way.

| Package | Command |
| --- | --- |
| `inertiajs/inertia-laravel` | `inertia:middleware` |
| `knuckleswtf/scribe` | `scribe:strategy` |
| `laravel-json-api/laravel` | `jsonapi:authorizer` |
| `laravel/dusk` | `dusk:make` |
| `laravel/folio` | `folio:page` |
| `laravel/mcp` | `make:mcp-tool` |
| `laravel/pennant` | `pennant:feature` |
| `livewire/volt` | `make:volt` |
| `lorisleiva/laravel-actions` | `make:action` |
| `maatwebsite/excel` | `make:export` |
| `owen-it/laravel-auditing` | `auditing:audit-driver` |
| `rappasoft/laravel-livewire-tables` | `make:datatable` |
| `rebing/graphql-laravel` | `make:graphql:type` |
| `spatie/laravel-data` | `make:data` |
| `spatie/laravel-fractal` | `make:transformer` |
| `spatie/laravel-view-models` | `make:view-model` |
| `wendelladriel/laravel-validated-dto` | `make:dto` |
| `worksome/request-factories` | `make:request-factory` |

`make:setting` from `spatie/laravel-settings` and `permission:create-role` from `spatie/laravel-permission` are tested too. They are not generators, so they accept the option but ignore it, with a warning.

## How it works

When Artisan starts, each registered command is replaced by a generated class that extends it and adds the traits of [`internachi/modularize`](https://github.com/InterNACHI/modularize). A `final` command can't be extended, so a non-final copy of it is used.

The generated classes are stored in `storage/framework/cache/modular-commands`.

## Related packages

- [Modular Pest](https://github.com/konanyhin/modular-pest): run the tests of one module, and enforce module boundaries
- [Modular Boot](https://github.com/konanyhin/modular-boot): load config, schedules and channels of modules, also when routes are cached

## Testing

```bash
composer test
composer test:integration
```

The integration tests run the commands of 20 real packages.

## Contributing

Thank you for considering contributing to Modular Commands! Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## License

Modular Commands is open-sourced software licensed under the [MIT license](LICENSE.md).
