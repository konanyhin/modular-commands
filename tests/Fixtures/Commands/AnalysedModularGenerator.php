<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;
use Konanyhin\ModularCommands\Concerns\ModularizeVendorGenerator;

/**
 * Only generated wrappers use the trait, so PHPStan needs this class to analyse it.
 */
class AnalysedModularGenerator extends GeneratorCommand
{
    use ModularizeVendorGenerator;

    protected $name = 'make:analysed';

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }
}
