<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Konanyhin\ModularCommands\Concerns\ModularizeVendorGenerator;

/**
 * Only generated wrappers use the trait, so PHPStan needs this class to analyse it.
 */
class AnalysedModularGenerator extends MakeParcelCommand
{
    use ModularizeVendorGenerator;

    protected $name = 'make:analysed';
}
