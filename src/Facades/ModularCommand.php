<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Facades;

use Illuminate\Support\Facades\Facade;
use Konanyhin\ModularCommands\ModularCommandRegistry;

/**
 * @method static ModularCommandRegistry register(string|array<int, string> $commands)
 * @method static ModularCommandRegistry registerLaravelDefaults()
 * @method static ModularCommandRegistry strict(bool $strict = true)
 * @method static bool isStrict()
 * @method static list<string> all()
 * @method static bool has(string $command)
 * @method static bool isExpected(string $command)
 * @method static void clear()
 *
 * @see ModularCommandRegistry
 */
final class ModularCommand extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ModularCommandRegistry::class;
    }
}
