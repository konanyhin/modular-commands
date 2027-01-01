<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Concerns\CreatesMatchingTest;
use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Input\InputOption;

/**
 * Has the --test option of Laravel, and calls make:widget in the way that --nested names.
 */
class MakeParcelCommand extends GeneratorCommand
{
    use CreatesMatchingTest;

    protected $name = 'make:parcel';

    protected $type = 'Parcel';

    public function handle(): void
    {
        parent::handle();

        match ($this->option('nested')) {
            'silent' => $this->callSilent('make:widget', ['name' => 'Nested']),
            'silently' => $this->callSilently('make:widget', ['name' => 'Nested']),
            'class' => $this->call(MakeWidgetCommand::class, ['name' => 'Nested']),
            default => null,
        };
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Parcels';
    }

    /**
     * @return list<array{string, null, int, string}>
     */
    protected function getOptions(): array
    {
        return [['nested', null, InputOption::VALUE_REQUIRED, 'How to call make:widget']];
    }

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }
}
