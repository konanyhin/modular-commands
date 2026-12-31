<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Konanyhin\ModularCommands\Exceptions\CommandCannotBeModularizedException;
use Konanyhin\ModularCommands\Exceptions\CommandNotFoundException;
use Konanyhin\ModularCommands\Exceptions\ModuleOptionConflictException;
use Konanyhin\ModularCommands\Facades\ModularCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\AlreadyModularCommand;

it('throws CommandNotFoundException at Artisan start when a registered command does not exist', function (): void {
    // Arrange
    ModularCommand::register('make:nonexistent-command');

    // Act & Assert
    expect(fn () => $this->app->make(Kernel::class)->all())
        ->toThrow(CommandNotFoundException::class, 'make:nonexistent-command');
});

it('modularizes a final command class by adding the --module option', function (): void {
    // Arrange
    $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('vendor:final');

    // Act
    $this->artisan('vendor:final', ['--module' => 'billing'])->assertSuccessful();

    // Assert
    $command = $this->app->make(Kernel::class)->all()['vendor:final'];
    expect($command->getDefinition()->hasOption('module'))->toBeTrue();
});

it('throws CommandCannotBeModularizedException when a registered command is not a Laravel Command', function (): void {
    // Arrange
    ModularCommand::register('vendor:raw-symfony');

    // Act & Assert
    expect(fn () => $this->app->make(Kernel::class)->all())
        ->toThrow(CommandCannotBeModularizedException::class, 'vendor:raw-symfony');
});

it('throws ModuleOptionConflictException when a registered command already defines --module', function (): void {
    // Arrange
    ModularCommand::register('vendor:conflict');

    // Act & Assert
    expect(fn () => $this->app->make(Kernel::class)->all())
        ->toThrow(ModuleOptionConflictException::class, 'vendor:conflict');
});

it('silently skips a command that already uses the Modularize trait', function (): void {
    // Arrange
    $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('vendor:already-modular');

    // Act
    $this->artisan('vendor:already-modular', ['--module' => 'billing'])
        ->expectsOutput('billing')
        ->assertSuccessful();

    // Assert
    $command = $this->app->make(Kernel::class)->all()['vendor:already-modular'];
    expect($command::class)->toBe(AlreadyModularCommand::class);
});

it('does not wrap or validate commands during HTTP requests', function (): void {
    // Arrange
    ModularCommand::register('make:does-not-exist');
    $this->app['router']->get('/ping', static fn (): string => 'pong');

    // Act
    $response = $this->get('/ping');

    // Assert
    $response->assertOk()->assertSee('pong');
});
