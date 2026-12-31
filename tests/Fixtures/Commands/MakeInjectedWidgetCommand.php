<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Filesystem\Filesystem;
use Konanyhin\ModularCommands\Tests\Fixtures\Support\WidgetPrefix;

class MakeInjectedWidgetCommand extends GeneratorCommand
{
    protected $name = 'make:injected-widget';

    protected $description = 'Create a widget using an injected prefix';

    protected $type = 'InjectedWidget';

    public function __construct(
        Filesystem $files,
        private readonly WidgetPrefix $prefix,
    ) {
        parent::__construct($files);
    }

    protected function getNameInput(): string
    {
        return $this->prefix->prefix.parent::getNameInput();
    }

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\\Widgets';
    }
}
