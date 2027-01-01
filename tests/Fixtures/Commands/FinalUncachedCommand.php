<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Command;

/**
 * Only for tests of a cache that cannot be written: once another test has loaded the generated class, nothing is written.
 */
final class FinalUncachedCommand extends Command
{
    protected $name = 'vendor:final-uncached';
}
