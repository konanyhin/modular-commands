<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Exceptions;

final class ModuleOptionConflictException extends ModularCommandException
{
    public static function forCommand(string $commandName, string $commandClass): self
    {
        return new self(sprintf(
            'Cannot modularize command [%s] (%s): the command already defines a --module option.',
            $commandName,
            $commandClass,
        ));
    }
}
