<?php

declare(strict_types=1);

use InterNACHI\Modular\Support\ModularizedCommandsServiceProvider;
use Konanyhin\ModularCommands\Facades\ModularCommand;

beforeEach(function (): void {
    foreach (['app/Parcels', 'resources/views/foo', 'tests/Feature/Parcels', 'tests/Feature/View'] as $path) {
        $this->trackPathForCleanup($this->app->basePath($path));
    }
});

it('puts the matching test of a generator in the tests folder of the module', function (): void {
    // Arrange
    $this->app->register(ModularizedCommandsServiceProvider::class);
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:parcel');

    // Act
    $this->artisan('make:parcel', ['name' => 'Invoice', '--test' => true, '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($modulePath.'/src/Parcels/Invoice.php')->toBeFile()
        ->and($modulePath.'/tests/Feature/Parcels/InvoiceTest.php')->toBeFile();
});

it('keeps the matching test of a generator in the app without --module', function (): void {
    // Arrange
    ModularCommand::register('make:parcel');

    // Act
    $this->artisan('make:parcel', ['name' => 'Invoice', '--test' => true])->assertSuccessful();

    // Assert
    expect($this->app->basePath('tests/Feature/Parcels/InvoiceTest.php'))->toBeFile();
});

it('puts the test of make:view in the module and refers to the view by its module name', function (string $framework): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::registerLaravelDefaults();

    // Act
    $this->artisan('make:view', ['name' => 'foo.bar', $framework => true, '--module' => 'billing'])->assertSuccessful();

    // Assert
    $test = $modulePath.'/tests/Feature/View/Foo/BarTest.php';
    expect($modulePath.'/resources/views/foo/bar.blade.php')->toBeFile()
        ->and($test)->toBeFile()
        ->and(file_get_contents($test))->toContain("view('billing::foo.bar'")
        ->and($this->app->basePath('tests/Feature/View'))->not->toBeDirectory();
})->with(['--pest', '--phpunit']);

it('gives the PHPUnit test of make:view the namespace of the module', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::registerLaravelDefaults();

    // Act
    $this->artisan('make:view', ['name' => 'foo.bar', '--phpunit' => true, '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect(file_get_contents($modulePath.'/tests/Feature/View/Foo/BarTest.php'))
        ->toContain('namespace Modules\\Billing\\Tests\\Feature\\View\\Foo;');
});

it('keeps the test of make:view in the app without --module', function (): void {
    // Arrange
    ModularCommand::registerLaravelDefaults();

    // Act
    $this->artisan('make:view', ['name' => 'foo.bar', '--phpunit' => true])->assertSuccessful();

    // Assert
    expect(file_get_contents($this->app->basePath('tests/Feature/View/Foo/BarTest.php')))
        ->toContain('namespace Tests\\Feature\\View\\Foo;')
        ->toContain("view('foo.bar'");
});
