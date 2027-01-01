<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;

/**
 * Generates into `Tests\Probes`, with a configurable directory to reproduce vendor path quirks.
 */
class MakeProbeCommand extends GeneratorCommand
{
    protected $name = 'make:probe';

    protected $type = 'Probe';

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }

    protected function rootNamespace(): string
    {
        return 'Tests\\Probes';
    }

    protected function getPath($name): string
    {
        $directory = config()->string('probe.directory');

        return $directory.str_replace('\\', '/', substr((string) $name, strlen($this->rootNamespace()))).'.php';
    }
}
