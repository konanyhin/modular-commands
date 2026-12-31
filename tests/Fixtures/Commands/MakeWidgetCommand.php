<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Input\InputOption;

class MakeWidgetCommand extends GeneratorCommand
{
    protected $name = 'make:widget';

    protected $description = 'Create a new widget class';

    protected $aliases = ['widget:make'];

    protected $type = 'Widget';

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\\Widgets';
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    protected function getOptions(): array
    {
        return [
            ['force', 'f', InputOption::VALUE_NONE, 'Create the class even if the widget already exists'],
        ];
    }
}
