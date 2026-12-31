<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use Closure;
use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Command;
use Illuminate\Contracts\Container\Container;
use InterNACHI\Modularize\Modularize;
use Konanyhin\ModularCommands\Exceptions\CommandNotFoundException;
use Konanyhin\ModularCommands\Exceptions\ModuleOptionConflictException;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

final readonly class CommandModularizer
{
    public function __construct(
        private Container $app,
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

        foreach ($commandNames as $commandName) {
            $this->modularizeOne($artisan, $commandName, $commandMap);
        }
    }

    /**
     * @param  array<string, class-string<SymfonyCommand>>  $commandMap
     */
    private function modularizeOne(Artisan $artisan, string $commandName, array &$commandMap): void
    {
        [$original, $isLazy] = $this->resolveOriginal($artisan, $commandName, $commandMap);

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
     * @return array{0: SymfonyCommand, 1: bool}
     */
    private function resolveOriginal(Artisan $artisan, string $commandName, array $commandMap): array
    {
        if ($artisan->has($commandName)) {
            return [$artisan->get($commandName), false];
        }

        if (isset($commandMap[$commandName])) {
            /** @var SymfonyCommand $command */
            $command = $this->app->make($commandMap[$commandName]);

            return [$command, true];
        }

        throw CommandNotFoundException::forCommand($commandName);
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
