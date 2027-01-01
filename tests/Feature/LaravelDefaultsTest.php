<?php

declare(strict_types=1);

use Illuminate\Console\Application as Artisan;
use Illuminate\Console\GeneratorCommand;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Log;
use InterNACHI\Modular\Support\ModularizedCommandsServiceProvider;
use Konanyhin\ModularCommands\Exceptions\CommandNotFoundException;
use Konanyhin\ModularCommands\Facades\ModularCommand;

beforeEach(function (): void {
    $this->startArtisanWithoutGenerators = function (): void {
        Artisan::forgetBootstrappers();

        new Artisan($this->app, $this->app->make(Dispatcher::class), $this->app->version());
    };
});

it('generates the files of Laravel generators in the module', function (string $command, string $name, string $expectedFile, string $expectedContents): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::registerLaravelDefaults();

    // Act
    $this->artisan($command, ['name' => $name, '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($modulePath.'/'.$expectedFile)->toBeFile()
        ->and(file_get_contents($modulePath.'/'.$expectedFile))->toContain($expectedContents);
})->with([
    'make:class' => ['make:class', 'Support/Money', 'src/Support/Money.php', 'namespace Modules\\Billing\\Support;'],
    'make:enum' => ['make:enum', 'Enums/Status', 'src/Enums/Status.php', 'namespace Modules\\Billing\\Enums;'],
    'make:interface' => ['make:interface', 'Contracts/Gateway', 'src/Contracts/Gateway.php', 'namespace Modules\\Billing\\Contracts;'],
    'make:trait' => ['make:trait', 'Concerns/HasInvoices', 'src/Concerns/HasInvoices.php', 'namespace Modules\\Billing\\Concerns;'],
    'make:scope' => ['make:scope', 'PaidScope', 'src/Models/Scopes/PaidScope.php', 'namespace Modules\\Billing\\Models\\Scopes;'],
    'make:job-middleware' => ['make:job-middleware', 'Throttled', 'src/Jobs/Middleware/Throttled.php', 'namespace Modules\\Billing\\Jobs\\Middleware;'],
    'make:view' => ['make:view', 'invoices/show', 'resources/views/invoices/show.blade.php', '<div>'],
    'make:config' => ['make:config', 'payments', 'config/payments.php', 'return ['],
]);

it('can be chained with other commands', function (): void {
    // Act
    ModularCommand::registerLaravelDefaults()->register('make:widget');

    // Assert
    expect(ModularCommand::has('make:widget'))->toBeTrue()
        ->and(ModularCommand::has('make:enum'))->toBeTrue();
});

it('ignores a generator that this Laravel version does not have, even in strict mode', function (): void {
    // Arrange
    ModularCommand::strict()->registerLaravelDefaults();

    // Act & Assert
    expect($this->startArtisanWithoutGenerators)
        ->not->toThrow(CommandNotFoundException::class);
});

it('does not log a generator that this Laravel version does not have', function (): void {
    // Arrange
    $this->app['env'] = 'local';
    Log::spy();
    ModularCommand::registerLaravelDefaults();

    // Act
    ($this->startArtisanWithoutGenerators)();

    // Assert
    Log::shouldNotHaveReceived('warning');
});

it('still requires a generator that is also registered by name', function (Closure $register): void {
    // Arrange
    ModularCommand::strict();
    $register();

    // Act & Assert
    expect($this->startArtisanWithoutGenerators)
        ->toThrow(CommandNotFoundException::class, 'make:enum');
})->with([
    'before the defaults' => [fn () => ModularCommand::register('make:enum')->registerLaravelDefaults()],
    'after the defaults' => [fn () => ModularCommand::registerLaravelDefaults()->register('make:enum')],
]);

/*
 * Fails when a new Laravel version adds a generator: add it to the defaults.
 */
it('leaves no generator of Laravel without --module', function (): void {
    // Arrange
    $laravelGenerators = array_keys(array_filter(
        $this->app->make(Kernel::class)->all(),
        static fn (object $command): bool => $command instanceof GeneratorCommand
            && array_filter(class_parents($command) + [$command::class], static fn (string $class): bool => $class !== GeneratorCommand::class
                && str_starts_with($class, 'Illuminate\\') && is_subclass_of($class, GeneratorCommand::class)) !== [],
    ));
    $this->refreshApplication();
    $this->app->register(ModularizedCommandsServiceProvider::class);
    ModularCommand::registerLaravelDefaults();

    // Act
    $commands = $this->app->make(Kernel::class)->all();

    // Assert
    $withoutModule = array_filter($laravelGenerators, static fn (string $name): bool => ! $commands[$name]->getDefinition()->hasOption('module'));
    expect(count($laravelGenerators))->toBeGreaterThan(25)
        ->and(array_values($withoutModule))->toBe([]);
});
