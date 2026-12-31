<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'make:lazy-widget', description: 'Create a lazy widget', aliases: ['lazy:widget'])]
class MakeLazyWidgetCommand extends GeneratorCommand
{
    protected $type = 'LazyWidget';

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\\LazyWidgets';
    }
}
