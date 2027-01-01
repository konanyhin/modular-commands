<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Stringable;

/**
 * Passes Stringable objects to getPath() and returns one from it, like the view generators of Backpack.
 */
class MakeStringablePathCommand extends GeneratorCommand
{
    protected $name = 'make:stringable-path';

    protected $type = 'View';

    public function handle(): void
    {
        $path = $this->getPath(new Stringable('admin/'.$this->getNameInput()));
        $this->makeDirectory((string) $path);
        $this->files->put((string) $path, '<div></div>');
    }

    protected function getPath($name)
    {
        return new Stringable(resource_path("views/{$name}.blade.php"));
    }

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }
}
