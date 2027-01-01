<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;

/**
 * Also creates a view, with getView() and viewPath() like Laravel's make:component.
 */
class MakeCardCommand extends GeneratorCommand
{
    protected $name = 'make:card';

    protected $type = 'Card';

    public function handle(): void
    {
        parent::handle();

        $path = $this->viewPath(str_replace('.', '/', $this->getView()).'.blade.php');
        $this->makeDirectory($path);
        $this->files->put($path, '<div></div>');
    }

    protected function getView(): string
    {
        return 'cards.'.strtolower($this->getNameInput());
    }

    protected function buildClass($name): string
    {
        return str_replace('{{ view }}', $this->getView(), parent::buildClass($name));
    }

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/card.stub';
    }
}
