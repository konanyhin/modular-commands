<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Auth\User;
use Konanyhin\ModularCommands\Facades\ModularCommand;

// 1. spatie/laravel-data
it('modularizes spatie/laravel-data make:data', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:data');

    // Act
    $this->artisan('make:data', [
        'name' => 'InvoiceData',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Data/InvoiceData.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Data;');
});

// 2. spatie/laravel-view-models
it('modularizes spatie/laravel-view-models make:view-model', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:view-model');

    // Act
    $this->artisan('make:view-model', [
        'name' => 'InvoiceViewModel',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/ViewModels/InvoiceViewModel.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\ViewModels;');
});

// 3. spatie/laravel-fractal
it('modularizes spatie/laravel-fractal make:transformer', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:transformer');

    // Act
    $this->artisan('make:transformer', [
        'name' => 'InvoiceTransformer',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Transformers/InvoiceTransformer.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Transformers;');
});

// 4. spatie/laravel-settings (plain Command, not GeneratorCommand)
it('modularizes spatie/laravel-settings make:setting with --module option', function (): void {
    // Arrange
    $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:setting');

    // Act
    $command = $this->app->make(Kernel::class)->all()['make:setting'];

    // Assert
    expect($command->getDefinition()->hasOption('module'))->toBeTrue();
});

it('warns that spatie/laravel-settings make:setting ignores --module', function (): void {
    // Arrange
    $this->createTestModule('billing', 'Modules\\Billing\\');
    $this->trackPathForCleanup($this->app->path('Settings'));
    ModularCommand::register('make:setting');

    // Act
    $pending = $this->artisan('make:setting', ['name' => 'InvoiceSettings', '--group' => 'billing', '--module' => 'billing']);

    // Assert
    $pending->expectsOutputToContain('[make:setting] does not support --module, so the option had no effect.')
        ->assertSuccessful();
});

// 5. spatie/laravel-permission (plain Command, not GeneratorCommand)
it('modularizes spatie/laravel-permission permission:create-role with --module option', function (): void {
    // Arrange
    $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('permission:create-role');

    // Act
    $command = $this->app->make(Kernel::class)->all()['permission:create-role'];

    // Assert
    expect($command->getDefinition()->hasOption('module'))->toBeTrue();
});

// 6. laravel/dusk
it('modularizes laravel/dusk dusk:make', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('dusk:make');

    // Act
    $this->artisan('dusk:make', [
        'name' => 'CheckoutTest',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/tests/Browser/CheckoutTest.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Tests\\Browser;');
});

// 7. laravel/folio
it('modularizes laravel/folio folio:page', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('folio:page');

    // Act
    $this->artisan('folio:page', [
        'name' => 'invoices/index',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/resources/views/pages/invoices/index.blade.php';
    expect(file_exists($expectedPath))->toBeTrue();
});

// 8. laravel/pennant
it('modularizes laravel/pennant pennant:feature', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('pennant:feature');

    // Act
    $this->artisan('pennant:feature', [
        'name' => 'InstantPayouts',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Features/InstantPayouts.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Features;');
});

// 9. livewire/volt
it('modularizes livewire/volt make:volt', function (): void {
    // Arrange
    (new Filesystem)->ensureDirectoryExists($this->app->resourcePath('views/livewire'));
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:volt');

    // Act
    $this->artisan('make:volt', [
        'name' => 'invoice-list',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/resources/views/livewire/invoice-list.blade.php';
    expect(file_exists($expectedPath))->toBeTrue();
});

// 10. laravel/mcp
it('modularizes laravel/mcp make:mcp-tool', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:mcp-tool');

    // Act
    $this->artisan('make:mcp-tool', [
        'name' => 'InvoiceTool',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Mcp/Tools/InvoiceTool.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Mcp\\Tools;');
});

// 11. inertiajs/inertia-laravel
it('modularizes inertiajs/inertia-laravel inertia:middleware', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('inertia:middleware');

    // Act
    $this->artisan('inertia:middleware', [
        'name' => 'HandleBillingRequests',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Http/Middleware/HandleBillingRequests.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Http\\Middleware;');
});

// 12. maatwebsite/excel
it('modularizes maatwebsite/excel make:export', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:export');

    // Act
    $this->artisan('make:export', [
        'name' => 'InvoicesExport',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Exports/InvoicesExport.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Exports;');
});

// 13. lorisleiva/laravel-actions
it('modularizes lorisleiva/laravel-actions make:action', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:action');

    // Act
    $this->artisan('make:action', [
        'name' => 'ChargeCustomer',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Actions/ChargeCustomer.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Actions;');
});

// 14. rebing/graphql-laravel
it('modularizes rebing/graphql-laravel make:graphql:type', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:graphql:type');

    // Act
    $this->artisan('make:graphql:type', [
        'name' => 'InvoiceType',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/GraphQL/Types/InvoiceType.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\GraphQL\\Types;');
});

// 15. laravel-json-api/laravel
it('modularizes laravel-json-api/laravel jsonapi:authorizer', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('jsonapi:authorizer');

    // Act
    $this->artisan('jsonapi:authorizer', [
        'name' => 'Invoice',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/JsonApi/Authorizers/InvoiceAuthorizer.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\JsonApi\\Authorizers;');
});

// 16. owen-it/laravel-auditing
it('modularizes owen-it/laravel-auditing auditing:audit-driver', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('auditing:audit-driver');

    // Act
    $this->artisan('auditing:audit-driver', [
        'name' => 'BillingAuditDriver',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/AuditDrivers/BillingAuditDriver.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\AuditDrivers;');
});

// 17. knuckleswtf/scribe
it('modularizes knuckleswtf/scribe scribe:strategy', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('scribe:strategy');

    // Act
    $this->artisan('scribe:strategy', [
        'name' => 'BillingMetadataStrategy',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Docs/Strategies/BillingMetadataStrategy.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Docs\\Strategies;');
});

// 18. rappasoft/laravel-livewire-tables
it('modularizes rappasoft/laravel-livewire-tables make:datatable', function (): void {
    // Arrange
    if (! class_exists('App\\Models\\User')) {
        class_alias(User::class, 'App\\Models\\User');
    }

    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:datatable');

    // Act
    $this->artisan('make:datatable', [
        'name' => 'InvoicesTable',
        'model' => 'User',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/Livewire/InvoicesTable.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Livewire;');
});

// 19. worksome/request-factories (real-world final command)
it('modularizes worksome/request-factories make:request-factory even though it is declared final', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:request-factory');

    // Act
    $this->artisan('make:request-factory', [
        'name' => 'InvoiceRequestFactory',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/tests/RequestFactories/InvoiceRequestFactory.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\Tests\\RequestFactories;');
});

// 20. wendelladriel/laravel-validated-dto (real-world final command)
it('modularizes wendelladriel/laravel-validated-dto make:dto even though it is declared final', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:dto');

    // Act
    $this->artisan('make:dto', [
        'name' => 'InvoiceDTO',
        '--module' => 'billing',
    ])->assertSuccessful();

    // Assert
    $expectedPath = $modulePath.'/src/DTOs/InvoiceDTO.php';
    expect(file_exists($expectedPath))->toBeTrue()
        ->and(file_get_contents($expectedPath))->toContain('namespace Modules\\Billing\\DTOs;')
        ->and(file_get_contents($expectedPath))->toContain('class InvoiceDTO');
});
