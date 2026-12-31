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
