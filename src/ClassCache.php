<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use Illuminate\Filesystem\Filesystem;
use Konanyhin\ModularCommands\Exceptions\CacheNotWritableException;
use Throwable;

/**
 * Writes the generated classes to the storage folder of the app.
 *
 * @internal
 */
final readonly class ClassCache
{
    public function __construct(private Filesystem $files) {}

    public function write(string $file, string $code): void
    {
        try {
            $this->files->ensureDirectoryExists(dirname($file));
            $this->files->replace($file, $code);
        } catch (Throwable $throwable) {
            throw CacheNotWritableException::directory(dirname($file), $throwable);
        }
    }
}
