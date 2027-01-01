<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use InterNACHI\Modularize\Modularize;
use InterNACHI\Modularize\ModularizeGeneratorCommand;
use Konanyhin\ModularCommands\Concerns\ModularizeVendorGenerator;
use Konanyhin\ModularCommands\Exceptions\CommandCannotBeModularizedException;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\FinalVendorCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeBadgeCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeFinalWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeLazyWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\PlainVendorCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\RawSymfonyCommand;
use Konanyhin\ModularCommands\WrapperClassGenerator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Process\Process;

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

it('does not load a wrapper that version 0.1.0 of this package cached', function (): void {
    // Arrange
    $cacheDir = $this->app->storagePath('framework/cache/modular-commands-upgrade');
    $this->trackPathForCleanup($cacheDir);
    $mtime = filemtime((string) (new ReflectionClass(MakeBadgeCommand::class))->getFileName());
    $hash = substr(hash('sha256', MakeBadgeCommand::class.'|'.ModularizeVendorGenerator::class.'|'.$mtime), 0, 16);
    $files = new Filesystem;
    $files->ensureDirectoryExists($cacheDir);
    $files->put("{$cacheDir}/Modularized_{$hash}.php", "<?php throw new RuntimeException('The old wrapper was loaded.');");

    // Act
    $wrapperClass = (new WrapperClassGenerator($files, $cacheDir))->generate(MakeBadgeCommand::class);

    // Assert
    expect(is_subclass_of($wrapperClass, MakeBadgeCommand::class))->toBeTrue();
});

it('generates a new wrapper when a parent class or trait of the command changes', function (string $changed): void {
    // Arrange
    $files = new Filesystem;
    $directory = sys_get_temp_dir().'/modular-commands-'.bin2hex(random_bytes(6));
    $this->trackPathForCleanup($directory);
    $files->ensureDirectoryExists($directory);
    $id = 'Changed'.bin2hex(random_bytes(6));
    $sources = [
        'Trait' => "trait {$id}Trait {}",
        'Parent' => "abstract class {$id}Parent extends Illuminate\\Console\\Command { use {$id}Trait; }",
        'Command' => "class {$id}Command extends {$id}Parent { protected \$name = 'vendor:changed'; }",
    ];

    foreach ($sources as $name => $source) {
        $files->put("{$directory}/{$name}.php", '<?php '.$source);
        require "{$directory}/{$name}.php";
    }

    $generator = new WrapperClassGenerator($files, $directory.'/cache');
    $before = $generator->generate($id.'Command');

    // Act
    touch("{$directory}/{$changed}.php", time() + 60);
    clearstatcache();

    // Assert
    expect($generator->generate($id.'Command'))->not->toBe($before);
})->with(['Trait', 'Parent', 'Command']);

it('copies a final command again when the app runs from another folder', function (): void {
    // Arrange
    $files = new Filesystem;
    $root = sys_get_temp_dir().'/modular-commands-'.bin2hex(random_bytes(6));
    $this->trackPathForCleanup($root);
    $run = <<<'PHP'
        require $argv[1];
        require $argv[2].'/ReleasedCommand.php';
        $generator = new Konanyhin\ModularCommands\WrapperClassGenerator(new Illuminate\Filesystem\Filesystem, $argv[3]);
        echo (new ($generator->generate('ReleasedCommand')))->directory();
        PHP;
    $directoryIn = function (string $release) use ($files, $root, $run): string {
        $files->ensureDirectoryExists("{$root}/{$release}");
        $files->put("{$root}/{$release}/ReleasedCommand.php", "<?php final class ReleasedCommand extends Illuminate\\Console\\Command { protected \$name = 'vendor:released'; public function directory(): string { return __DIR__; } }");
        touch("{$root}/{$release}/ReleasedCommand.php", 1_700_000_000);

        return (new Process([PHP_BINARY, '-r', $run, dirname(__DIR__, 2).'/vendor/autoload.php', "{$root}/{$release}", "{$root}/cache"]))->mustRun()->getOutput();
    };
    $directoryIn('release-1');

    // Act
    $directory = $directoryIn('release-2');

    // Assert
    expect($directory)->toBe($root.'/release-2');
});
