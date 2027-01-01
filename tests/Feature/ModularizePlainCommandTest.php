<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use InterNACHI\Modular\Support\ModuleConfig;
use Konanyhin\ModularCommands\Facades\ModularCommand;

it('adds the --module option to a plain vendor command and runs without --module', function (): void {
    // Arrange
    ModularCommand::register('vendor:greet');

    // Act
    $pending = $this->artisan('vendor:greet', ['name' => 'World']);

    // Assert
    $pending->expectsOutput('Hello World')->assertSuccessful();
});

it('passes --module value and exposes module() resolution on a plain vendor command', function (): void {
    // Arrange
    $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('vendor:greet');

    // Act
    $pending = $this->artisan('vendor:greet', [
        'name' => 'World',
        '--module' => 'billing',
    ]);

    // Assert
    $pending->expectsOutput('Hello World [billing]')->assertSuccessful();

    $command = $this->app->make(Kernel::class)->all()['vendor:greet'];
    expect($command->getDefinition()->hasOption('module'))->toBeTrue();

    $moduleMethod = new ReflectionMethod($command, 'module');
    expect($moduleMethod->getReturnType()?->getName())->toBe(ModuleConfig::class);
});

it('warns when a plain vendor command ignores --module', function (): void {
    // Arrange
    ModularCommand::register('vendor:final');

    // Act
    $pending = $this->artisan('vendor:final', ['--module' => 'billing']);

    // Assert
    $pending->expectsOutputToContain('[vendor:final] does not support --module, so the option had no effect.')
        ->assertSuccessful();
});

it('does not warn when a plain vendor command uses --module', function (): void {
    // Arrange
    ModularCommand::register('vendor:greet');

    // Act
    $pending = $this->artisan('vendor:greet', ['name' => 'World', '--module' => 'billing']);

    // Assert
    $pending->doesntExpectOutputToContain('does not support --module')->assertSuccessful();
});

it('does not warn when a plain vendor command runs without --module', function (): void {
    // Arrange
    ModularCommand::register('vendor:final');

    // Act
    $pending = $this->artisan('vendor:final');

    // Assert
    $pending->doesntExpectOutputToContain('does not support --module')->assertSuccessful();
});

it('keeps the stubs of a command that finds them from the file of its own class', function (array $options): void {
    // Arrange
    ModularCommand::register('vendor:stub');

    // Act
    $pending = $this->artisan('vendor:stub', $options);

    // Assert
    $pending->expectsOutputToContain('final class {{ class }}')->assertSuccessful();
})->with([
    'without --module' => [[]],
    'with --module' => [['--module' => 'billing']],
]);
