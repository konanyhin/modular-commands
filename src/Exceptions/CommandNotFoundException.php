<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Exceptions;

final class CommandNotFoundException extends ModularCommandException
{
    public static function forCommand(string $commandName): self
    {
        return new self(sprintf(
            'Cannot modularize command [%s]: the command is not registered in Artisan.',
            $commandName,
        ));
    }
}
