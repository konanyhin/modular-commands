<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;

final class MakeFinalWidgetCommand extends GeneratorCommand
{
    protected $name = 'make:final-widget';

    protected $description = 'Create a new widget from a final generator command';

    protected $type = 'FinalWidget';

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }

    final protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\\FinalWidgets';
    }
}
