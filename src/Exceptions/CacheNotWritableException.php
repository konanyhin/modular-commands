<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Exceptions;

use Throwable;

final class CacheNotWritableException extends ModularCommandException
{
    public static function directory(string $directory, Throwable $previous): self
    {
        return new self(
            sprintf('Cannot add --module to commands: the folder [%s] is not writable.', $directory),
            previous: $previous,
        );
    }
}
