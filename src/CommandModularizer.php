<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use Closure;
use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Command;
use Illuminate\Contracts\Foundation\Application;
use InterNACHI\Modularize\Modularize;
use Konanyhin\ModularCommands\Exceptions\CacheNotWritableException;
use Konanyhin\ModularCommands\Exceptions\CommandNotFoundException;
use Konanyhin\ModularCommands\Exceptions\ModularCommandException;
use Konanyhin\ModularCommands\Exceptions\ModuleOptionConflictException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

final readonly class CommandModularizer
{
    public function __construct(
        private Application $app,
        private ModularCommandRegistry $registry,
        private WrapperClassGenerator $generator,
    ) {}

    public function modularize(Artisan $artisan): void
    {
        $commandNames = $this->registry->all();

        if ($commandNames === []) {
            return;
        }

        $commandMap = $this->readCommandMap($artisan);

        try {
            foreach ($commandNames as $commandName) {
                $this->modularizeOne($artisan, $commandName, $commandMap);
            }
        } catch (CacheNotWritableException $cacheNotWritableException) {
            // The commands still work without --module, so Artisan must not stop, for example on a read-only server.
            $this->report($cacheNotWritableException);
        }
    }

    /**
     * @param  array<string, class-string<SymfonyCommand>>  $commandMap
     */
    private function modularizeOne(Artisan $artisan, string $commandName, array &$commandMap): void
    {
        $resolved = $this->resolveOriginal($artisan, $commandName, $commandMap);

        if ($resolved === null) {
            $this->handleMissingCommand($commandName);

            return;
        }

        [$original, $isLazy] = $resolved;

        if ($this->isAlreadyModular($original::class)) {
            return;
        }

        $wrapperClass = $this->generator->generate($original::class, $commandName);

        if ($original->getDefinition()->hasOption('module')) {
            throw ModuleOptionConflictException::forCommand($commandName, $original::class);
        }

        /** @var Command $wrapped */
        $wrapped = $this->app->make($wrapperClass);

        if ($isLazy) {
            $this->updateCommandMap($artisan, $commandMap, $original::class, $wrapperClass);
        }

        $this->addCommand($artisan, $wrapped);
    }

    /**
     * @param  array<string, class-string<SymfonyCommand>>  $commandMap
     * @return array{0: SymfonyCommand, 1: bool}|null
     */
    private function resolveOriginal(Artisan $artisan, string $commandName, array $commandMap): ?array
    {
        if ($artisan->has($commandName)) {
            return [$artisan->get($commandName), false];
        }

        if (isset($commandMap[$commandName])) {
            /** @var SymfonyCommand $command */
            $command = $this->app->make($commandMap[$commandName]);

            return [$command, true];
        }

        return null;
    }

    /**
     * A missing command is expected when its package is a dev dependency, so it must not break Artisan.
     */
    private function handleMissingCommand(string $commandName): void
    {
        if (! $this->registry->isExpected($commandName)) {
            return;
        }

        $this->report(CommandNotFoundException::forCommand($commandName));
    }

    /**
     * Only the local environment logs it, because that is where the cause can be found and fixed.
     */
    private function report(ModularCommandException $exception): void
    {
        if ($this->registry->isStrict()) {
            throw $exception;
        }

        if ($this->app->environment('local')) {
            $this->app->make(LoggerInterface::class)->warning($exception->getMessage());
        }
    }

    /**
     * @param  class-string  $commandClass
     */
    private function isAlreadyModular(string $commandClass): bool
    {
        return in_array(Modularize::class, class_uses_recursive($commandClass), true);
    }

    /**
     * @return array<string, class-string<SymfonyCommand>>
     */
    private function readCommandMap(Artisan $artisan): array
    {
        /** @var Closure(Artisan): array<string, class-string<SymfonyCommand>> $reader */
        $reader = Closure::bind(
            static fn (Artisan $console): array => $console->commandMap,
            null,
            Artisan::class,
        );

        return $reader($artisan);
    }

    /**
     * @param  array<string, class-string<SymfonyCommand>>  $commandMap
     * @param  class-string<SymfonyCommand>  $originalClass
     * @param  class-string<Command>  $wrapperClass
     */
    private function updateCommandMap(
        Artisan $artisan,
        array &$commandMap,
        string $originalClass,
        string $wrapperClass,
    ): void {
        foreach ($commandMap as $name => $class) {
            if ($class === $originalClass) {
                $commandMap[$name] = $wrapperClass;
            }
        }

        /** @var Closure(Artisan, array<string, class-string<SymfonyCommand>>): void $writer */
        $writer = Closure::bind(
            static function (Artisan $console, array $map): void {
                /** @var array<string, Command|string> $map */
                $console->commandMap = $map;
            },
            null,
            Artisan::class,
        );

        $writer($artisan, $commandMap);
    }

    private function addCommand(Artisan $artisan, Command $command): void
    {
        $artisan->add($command);
    }
}
