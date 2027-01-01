<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Konanyhin\ModularCommands\Exceptions\CacheNotWritableException;
use Konanyhin\ModularCommands\Facades\ModularCommand;
use Konanyhin\ModularCommands\WrapperClassGenerator;

beforeEach(function (): void {
    // A file in place of the cache folder: unlike permissions, this also stops root from writing.
    $file = (string) tempnam(sys_get_temp_dir(), 'modular-commands');
    $this->trackPathForCleanup($file);
    $this->app->instance(WrapperClassGenerator::class, new WrapperClassGenerator(new Filesystem, $file));
});

it('leaves a command as it is when the cache folder is not writable', function (string $command): void {
    // Arrange
    ModularCommand::register($command);

    // Act
    $commands = $this->app->make(Kernel::class)->all();

    // Assert
    expect($commands[$command]->getDefinition()->hasOption('module'))->toBeFalse();
})->with(['vendor:uncached', 'vendor:final-uncached']);

it('logs a cache folder that is not writable in the local environment', function (): void {
    // Arrange
    Log::spy();
    $this->app['env'] = 'local';
    ModularCommand::register('vendor:uncached');

    // Act
    $this->app->make(Kernel::class)->all();

    // Assert
    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, 'is not writable'));
});

it('throws when the cache folder is not writable in strict mode', function (): void {
    // Arrange
    ModularCommand::strict()->register('vendor:uncached');

    // Act & Assert
    expect(fn () => $this->app->make(Kernel::class)->all())
        ->toThrow(CacheNotWritableException::class, 'is not writable');
});
