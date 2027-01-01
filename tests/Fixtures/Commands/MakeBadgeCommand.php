<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;

/**
 * Also creates a view, but has no getView() that tells its name.
 */
class MakeBadgeCommand extends GeneratorCommand
{
    protected $name = 'make:badge';

    protected $type = 'Badge';

    public function handle(): void
    {
        parent::handle();

        $path = $this->viewPath('badges/badge.blade.php');
        $this->makeDirectory($path);
        $this->files->put($path, '<div></div>');
    }

    protected function buildClass($name): string
    {
        return str_replace('{{ view }}', 'badges.badge', parent::buildClass($name));
    }

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/card.stub';
    }
}
