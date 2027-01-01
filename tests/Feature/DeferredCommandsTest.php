<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Konanyhin\ModularCommands\Facades\ModularCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\DeferredVendorCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\DeferredCommandsServiceProvider;

it('modularizes a command registered by a deferred service provider', function (): void {
    // Arrange
    $this->app->addDeferredServices([DeferredVendorCommand::class => DeferredCommandsServiceProvider::class]);
    ModularCommand::register('vendor:deferred');

    // Act
    $command = $this->app->make(Kernel::class)->all()['vendor:deferred'];

    // Assert
    expect($command->getDefinition()->hasOption('module'))->toBeTrue();
});

it('keeps commands modular when the Artisan application is rebuilt', function (): void {
    // Arrange
    ModularCommand::register('make:widget');
    $kernel = $this->app->make(Kernel::class);
    $kernel->all();

    // Act
    $kernel->setArtisan(null);

    $command = $kernel->all()['make:widget'];

    // Assert
    expect($command->getDefinition()->hasOption('module'))->toBeTrue();
});

it('modularizes Laravel core generators that internachi/modular does not cover', function (
    string $commandName,
    string $name,
    string $expectedFile,
    ?string $expectedNamespace,
): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register($commandName);

    // Act
    $this->artisan($commandName, ['name' => $name, '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($modulePath.'/'.$expectedFile)->toBeFile();

    if ($expectedNamespace !== null) {
        expect(file_get_contents($modulePath.'/'.$expectedFile))->toContain("namespace {$expectedNamespace};");
    }
})->with([
    'make:class' => ['make:class', 'Ledger', 'src/Ledger.php', 'Modules\\Billing'],
    'make:enum' => ['make:enum', 'Currency', 'src/Currency.php', 'Modules\\Billing'],
    'make:interface' => ['make:interface', 'Payable', 'src/Payable.php', 'Modules\\Billing'],
    'make:trait' => ['make:trait', 'HasInvoices', 'src/HasInvoices.php', 'Modules\\Billing'],
    'make:scope' => ['make:scope', 'PaidScope', 'src/Models/Scopes/PaidScope.php', 'Modules\\Billing\\Models\\Scopes'],
    'make:job-middleware' => ['make:job-middleware', 'Throttle', 'src/Jobs/Middleware/Throttle.php', 'Modules\\Billing\\Jobs\\Middleware'],
    'make:view' => ['make:view', 'invoices.index', 'resources/views/invoices/index.blade.php', null],
    'make:config' => ['make:config', 'billing', 'config/billing.php', null],
]);
