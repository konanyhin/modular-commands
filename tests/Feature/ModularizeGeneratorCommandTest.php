<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Konanyhin\ModularCommands\Facades\ModularCommand;
use Symfony\Component\Console\Exception\InvalidOptionException;

it('generates files in the module directory with module namespace when --module is passed', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:widget');

    // Act
    $this->artisan('make:widget', [
        'name' => 'InvoiceWidget',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Widgets/InvoiceWidget.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Widgets;')
        ->and(file_get_contents($expectedPath))->toContain('final class InvoiceWidget');
});

it('preserves default application path and namespace when --module is omitted', function (): void {
    // Arrange
    $this->createTestModule('billing', 'Modules\\Billing\\');
    $this->trackPathForCleanup($this->app->path('Widgets'));
    ModularCommand::register('make:widget');

    // Act
    $this->artisan('make:widget', [
        'name' => 'AppWidget',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $this->app->path('Widgets/AppWidget.php');
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace App\\Widgets;')
        ->and(file_get_contents($expectedPath))->toContain('final class AppWidget');
});

it('supports nested subdirectories inside a module', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:widget');

    // Act
    $this->artisan('make:widget', [
        'name' => 'Admin/SummaryWidget',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Widgets/Admin/SummaryWidget.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Widgets\\Admin;');
});

it('throws InvalidOptionException when --module references a nonexistent module', function (): void {
    // Arrange
    ModularCommand::register('make:widget');

    // Act & Assert
    expect(fn () => $this->artisan('make:widget', [
        'name' => 'OrphanWidget',
        '--module' => 'does-not-exist',
    ]))->toThrow(InvalidOptionException::class, 'does-not-exist');
});

it('modularizes multiple commands registered in bulk and forwards --module across nested calls', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register(['make:widget', 'make:gadget']);

    // Act
    $this->artisan('make:gadget', [
        'name' => 'Checkout',
        '--with-widget' => true,
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    expect(file_exists($modulePath.'/src/Gadgets/Checkout.php'))->toBeTrue()
        ->and(file_get_contents($modulePath.'/src/Gadgets/Checkout.php'))->toContain('namespace Modules\\Billing\\Gadgets;')
        ->and(file_exists($modulePath.'/src/Widgets/CheckoutWidget.php'))->toBeTrue()
        ->and(file_get_contents($modulePath.'/src/Widgets/CheckoutWidget.php'))->toContain('namespace Modules\\Billing\\Widgets;');
});

it('modularizes lazy commands declared with the Symfony AsCommand attribute', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:lazy-widget');

    // Act
    $this->artisan('make:lazy-widget', [
        'name' => 'DeferredWidget',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/LazyWidgets/DeferredWidget.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\LazyWidgets;');
});

it('preserves constructor dependency injection on wrapped commands', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:injected-widget');

    // Act
    $this->artisan('make:injected-widget', [
        'name' => 'Report',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Widgets/InjectedReport.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Widgets;')
        ->and(file_get_contents($expectedPath))->toContain('final class InjectedReport');
});

it('preserves command description, aliases and existing options', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:widget');

    // Act
    $commands = $this->app->make(Kernel::class)->all();
    $command = $commands['make:widget'];

    // Assert
    expect($command->getDescription())->toBe('Create a new widget class')
        ->and($command->getAliases())->toContain('widget:make')
        ->and($command->getDefinition()->hasOption('force'))->toBeTrue()
        ->and($command->getDefinition()->hasOption('module'))->toBeTrue();

    // Also verify invoking via alias with --force works inside the module
    (new Filesystem)->ensureDirectoryExists($modulePath.'/src/Widgets');
    $this->artisan('widget:make', [
        'name' => 'AliasedWidget',
        '--force' => true,
        '--module' => 'billing',
    ])->assertSuccessful();

    expect(file_exists($modulePath.'/src/Widgets/AliasedWidget.php'))->toBeTrue();
});

it('modularizes a final vendor generator command with __DIR__ stub resolution and final methods', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:final-widget');

    // Act
    $this->artisan('make:final-widget', [
        'name' => 'InvoiceFinalWidget',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/FinalWidgets/InvoiceFinalWidget.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\FinalWidgets;')
        ->and(file_get_contents($expectedPath))->toContain('final class InvoiceFinalWidget');
});
