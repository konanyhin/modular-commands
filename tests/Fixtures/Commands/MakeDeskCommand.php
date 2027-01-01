<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;

/**
 * Its stub names classes and a view of the app, like the CRUD and page controllers of Backpack.
 */
class MakeDeskCommand extends GeneratorCommand
{
    protected $name = 'make:desk';

    protected $type = 'Desk';

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/desk.stub';
    }
}
