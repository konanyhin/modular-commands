<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use InterNACHI\Modularize\Modularize;
use InterNACHI\Modularize\ModularizeGeneratorCommand;
use Konanyhin\ModularCommands\Exceptions\CommandCannotBeModularizedException;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\FinalVendorCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeFinalWidgetCommand;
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

it('clones and wraps a final plain command class with Modularize', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $this->trackPathForCleanup($cacheDir);
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);

    // Act
    $wrapperClass = $generator->generate(FinalVendorCommand::class);

    // Assert
    expect(is_subclass_of($wrapperClass, Command::class))->toBeTrue()
        ->and(class_uses_recursive($wrapperClass))->toContain(Modularize::class)
        ->and(class_uses_recursive($wrapperClass))->not->toContain(ModularizeGeneratorCommand::class);
});

it('clones and wraps a final generator command with ModularizeGeneratorCommand and preserves __DIR__ stubs', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $this->trackPathForCleanup($cacheDir);
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);

    // Act
    $wrapperClass = $generator->generate(MakeFinalWidgetCommand::class);

    // Assert
    expect(class_uses_recursive($wrapperClass))->toContain(ModularizeGeneratorCommand::class)
        ->and((new ReflectionClass($wrapperClass))->isFinal())->toBeFalse();
});

it('throws when a final command class has no readable source file', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands');
    $generator = new WrapperClassGenerator(new Filesystem, $cacheDir);
    $dynamicClass = 'DynamicFinalCommand_'.bin2hex(random_bytes(4));
    eval("final class {$dynamicClass} extends \\Illuminate\\Console\\Command { protected \$signature = 'vendor:eval-final'; }");

    // Act & Assert
    expect(fn (): string => $generator->generate($dynamicClass))
        ->toThrow(CommandCannotBeModularizedException::class, 'source file');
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
