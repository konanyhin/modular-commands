<?php

declare(strict_types=1);

use InterNACHI\Modular\Support\ModularizedCommandsServiceProvider;
use Konanyhin\ModularCommands\Facades\ModularCommand;

beforeEach(function (): void {
    foreach (['app/Parcels', 'app/Widgets', 'app/Nested.php', 'resources/views/admin'] as $path) {
        $this->trackPathForCleanup($this->app->basePath($path));
    }
});

it('passes the module to a nested command', function (string $way): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register(['make:parcel', 'make:widget']);

    // Act
    $this->artisan('make:parcel', ['name' => 'Invoice', '--nested' => $way, '--module' => 'billing'])
        ->doesntExpectOutputToContain('does not support --module')
        ->assertSuccessful();

    // Assert
    expect($modulePath.'/src/Widgets/Nested.php')->toBeFile()
        ->and($this->app->basePath('app/Widgets/Nested.php'))->not->toBeFile();
})->with(['silent', 'silently', 'class']);

it('gives a nested command the full class name in the module', function (string $namespace): void {
    // Arrange
    $this->trackPathForCleanup($this->app->basePath('app/Models/Ticket.php'));
    $modulePath = $this->createTestModule('billing', $namespace);
    $this->app->register(ModularizedCommandsServiceProvider::class);
    ModularCommand::register('make:parcel');

    // Act
    $this->artisan('make:parcel', ['name' => 'Invoice', '--nested' => 'model', '--module' => 'billing'])
        ->assertSuccessful();

    // Assert
    expect(file_get_contents($modulePath.'/src/Models/Ticket.php'))->toContain("namespace {$namespace}Models;");
})->with(['Modules\\Billing\\', 'App\\Modules\\Billing\\']);

it('keeps the files of a nested command in the app without --module', function (string $way): void {
    // Arrange
    ModularCommand::register(['make:parcel', 'make:widget']);

    // Act
    $this->artisan('make:parcel', ['name' => 'Invoice', '--nested' => $way])->assertSuccessful();

    // Assert
    expect($this->app->basePath('app/Widgets/Nested.php'))->toBeFile();
})->with(['silent', 'silently', 'class']);

it('supports a generator that uses Stringable objects for its paths', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:stringable-path');

    // Act
    $this->artisan('make:stringable-path', ['name' => 'ticket', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($modulePath.'/resources/views/admin/ticket.blade.php')->toBeFile()
        ->and($this->app->basePath('resources/views/admin/ticket.blade.php'))->not->toBeFile();
});
