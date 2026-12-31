<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Exceptions;

use Illuminate\Console\Command;

final class CommandCannotBeModularizedException extends ModularCommandException
{
    public static function finalClass(string $commandClass, ?string $commandName = null): self
    {
        return new self(sprintf(
            'Cannot modularize %s: class [%s] is declared final and cannot be extended.',
            self::formatTarget($commandName, $commandClass),
            $commandClass,
        ));
    }

    public static function anonymous(string $commandClass, ?string $commandName = null): self
    {
        return new self(sprintf(
            'Cannot modularize %s: anonymous command classes cannot be extended.',
            self::formatTarget($commandName, $commandClass),
        ));
    }

    public static function notLaravelCommand(string $commandClass, ?string $commandName = null): self
    {
        return new self(sprintf(
            'Cannot modularize %s: class [%s] must extend [%s].',
            self::formatTarget($commandName, $commandClass),
            $commandClass,
            Command::class,
        ));
    }

    private static function formatTarget(?string $commandName, string $commandClass): string
    {
        return $commandName !== null
            ? sprintf('command [%s]', $commandName)
            : sprintf('class [%s]', $commandClass);
    }
}
