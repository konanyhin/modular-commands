<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Finds its stubs from the file of its own class, like the commands of Filament.
 */
class StubNextToClassCommand extends Command
{
    protected $signature = 'vendor:stub';

    public function handle(): int
    {
        $this->line((string) file_get_contents($this->getDefaultStubPath().'/widget.stub'));

        return self::SUCCESS;
    }

    protected function getDefaultStubPath(): string
    {
        return Str::beforeLast((string) (new ReflectionClass($this))->getFileName(), 'Commands').'stubs';
    }
}
