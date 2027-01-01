<?php

declare(strict_types=1);

use Konanyhin\ModularCommands\Facades\ModularCommand;

beforeEach(function (): void {
    foreach (['app/Invoice.php', 'resources/views/cards', 'resources/views/badges'] as $path) {
        $this->trackPathForCleanup($this->app->basePath($path));
    }
});

it('puts the view of a generator in the module and refers to it by its module name', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:card');

    // Act
    $this->artisan('make:card', ['name' => 'Invoice', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($modulePath.'/resources/views/cards/invoice.blade.php')->toBeFile()
        ->and($this->app->basePath('resources/views/cards/invoice.blade.php'))->not->toBeFile()
        ->and(file_get_contents($modulePath.'/src/Invoice.php'))->toContain("\$view = 'billing::cards.invoice';");
});

it('keeps the view of a generator in the app without --module', function (): void {
    // Arrange
    ModularCommand::register('make:card');

    // Act
    $this->artisan('make:card', ['name' => 'Invoice'])->assertSuccessful();

    // Assert
    expect($this->app->basePath('resources/views/cards/invoice.blade.php'))->toBeFile()
        ->and(file_get_contents($this->app->basePath('app/Invoice.php')))->toContain("\$view = 'cards.invoice';");
});

it('keeps a view in the app when its name is unknown, so the class still finds it', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:badge');

    // Act
    $this->artisan('make:badge', ['name' => 'Invoice', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($this->app->basePath('resources/views/badges/badge.blade.php'))->toBeFile()
        ->and(file_get_contents($modulePath.'/src/Invoice.php'))->toContain("\$view = 'badges.badge';");
});
