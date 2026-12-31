<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use InterNACHI\Modularize\Modularize;
use InterNACHI\Modularize\ModularizeGeneratorCommand;
use Konanyhin\ModularCommands\Exceptions\CommandCannotBeModularizedException;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\FinalVendorCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeLazyWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\PlainVendorCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\RawSymfonyCommand;
use Konanyhin\ModularCommands\WrapperClassGenerator;
use Symfony\Component\Console\Attribute\AsCommand;

it('generates a subclass using ModularizeGeneratorCommand for a GeneratorCommand', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $this->trackPathForCleanup($cacheDir);
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);

    // Act
    $wrapperClass = $generator->generate(MakeWidgetCommand::class);

    // Assert
    expect(is_subclass_of($wrapperClass, MakeWidgetCommand::class))->toBeTrue()
        ->and(class_uses_recursive($wrapperClass))->toContain(ModularizeGeneratorCommand::class)
        ->and(class_uses_recursive($wrapperClass))->toContain(Modularize::class)
        ->and((new Filesystem)->isDirectory($cacheDir))->toBeTrue();
});

it('generates a subclass using only Modularize for a plain Command', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $this->trackPathForCleanup($cacheDir);
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);

    // Act
    $wrapperClass = $generator->generate(PlainVendorCommand::class);

    // Assert
    expect(is_subclass_of($wrapperClass, PlainVendorCommand::class))->toBeTrue()
        ->and(class_uses_recursive($wrapperClass))->toContain(Modularize::class)
        ->and(class_uses_recursive($wrapperClass))->not->toContain(ModularizeGeneratorCommand::class);
});

it('reuses the same wrapper class on repeated calls', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $this->trackPathForCleanup($cacheDir);
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);

    // Act
    $first = $generator->generate(MakeWidgetCommand::class);
    $second = $generator->generate(MakeWidgetCommand::class);

    // Assert
    expect($second)->toBe($first);
});

it('preserves Symfony AsCommand attribute on generated subclasses', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $this->trackPathForCleanup($cacheDir);
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);

    // Act
    $wrapperClass = $generator->generate(MakeLazyWidgetCommand::class);
    $attributes = (new ReflectionClass($wrapperClass))->getAttributes(AsCommand::class);

    // Assert
    expect($attributes)->toHaveCount(1);

    $instance = $attributes[0]->newInstance();
    expect($instance->name)->toBe('make:lazy-widget|lazy:widget')
        ->and($instance->description)->toBe('Create a lazy widget');
});

it('throws when generating a wrapper for a final command class', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);

    // Act & Assert
    expect(fn (): string => $generator->generate(FinalVendorCommand::class))
        ->toThrow(CommandCannotBeModularizedException::class, 'final');
});

it('throws when generating a wrapper for an anonymous command class', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);
    $anonymous = new class extends Command
    {
        protected $signature = 'vendor:anon';
    };

    // Act & Assert
    expect(fn (): string => $generator->generate($anonymous::class))
        ->toThrow(CommandCannotBeModularizedException::class, 'anonymous');
});

it('throws when generating a wrapper for a non-Laravel Symfony command', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);

    // Act & Assert
    expect(fn (): string => $generator->generate(RawSymfonyCommand::class))
        ->toThrow(CommandCannotBeModularizedException::class, Command::class);
});
