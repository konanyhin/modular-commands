<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Log;
use Konanyhin\ModularCommands\Exceptions\CommandNotFoundException;
use Konanyhin\ModularCommands\Facades\ModularCommand;

it('skips a missing command and still modularizes the others', function (): void {
    // Arrange
    ModularCommand::register(['make:nonexistent-command', 'make:widget']);

    // Act
    $commands = $this->app->make(Kernel::class)->all();

    // Assert
    expect($commands)->not->toHaveKey('make:nonexistent-command')
        ->and($commands['make:widget']->getDefinition()->hasOption('module'))->toBeTrue();
});

it('logs a warning about a missing command in the local environment', function (): void {
    // Arrange
    $this->app['env'] = 'local';
    Log::spy();
    ModularCommand::register('make:nonexistent-command');

    // Act
    $this->app->make(Kernel::class)->all();

    // Assert
    Log::shouldHaveReceived('warning')
        ->withArgs(fn (string $message): bool => str_contains($message, 'make:nonexistent-command'))
        ->once();
});

it('does not log about missing commands outside the local environment', function (): void {
    // Arrange
    $this->app['env'] = 'production';
    Log::spy();
    ModularCommand::register('make:nonexistent-command');

    // Act
    $this->app->make(Kernel::class)->all();

    // Assert
    Log::shouldNotHaveReceived('warning');
});

it('throws CommandNotFoundException for a missing command in strict mode', function (): void {
    // Arrange
    ModularCommand::strict()->register('make:nonexistent-command');

    // Act & Assert
    expect(fn () => $this->app->make(Kernel::class)->all())
        ->toThrow(CommandNotFoundException::class, 'make:nonexistent-command');
});

it('can turn strict mode off again', function (): void {
    // Arrange
    ModularCommand::strict()->strict(false)->register('make:nonexistent-command');

    // Act
    $commands = $this->app->make(Kernel::class)->all();

    // Assert
    expect($commands)->not->toHaveKey('make:nonexistent-command');
});
