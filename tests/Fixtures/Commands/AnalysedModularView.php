<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Foundation\Console\ViewMakeCommand;
use Konanyhin\ModularCommands\Concerns\ModularizeViewGenerator;

/**
 * Only generated wrappers use the trait, so PHPStan needs this class to analyse it.
 */
class AnalysedModularView extends ViewMakeCommand
{
    use ModularizeViewGenerator;
}
