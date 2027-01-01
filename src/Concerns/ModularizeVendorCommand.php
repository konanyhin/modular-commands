<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Concerns;

use Illuminate\Console\Command;
use InterNACHI\Modularize\Modularize;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Extends the upstream trait for commands that are not generators: only the command itself can use the module,
 * so it warns when --module was given and the command never read it.
 *
 * @mixin Command
 */
trait ModularizeVendorCommand
{
    use Modularize;

    private bool $moduleOptionWasRead = false;

    /**
     * @param  string|null  $key
     * @return array<mixed>|bool|float|int|string|null
     */
    public function option($key = null)
    {
        if ($key === 'module') {
            $this->moduleOptionWasRead = true;
        }

        return parent::option($key);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->moduleOptionWasRead = false;

        $exitCode = parent::execute($input, $output);

        if ($input->getOption('module') !== null && ! $this->ranWithModule()) {
            $this->components->warn(sprintf(
                '[%s] does not support --module, so the option had no effect.',
                $this->getName(),
            ));
        }

        return $exitCode;
    }

    private function ranWithModule(): bool
    {
        return $this->moduleOptionWasRead;
    }
}
