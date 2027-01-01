<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Concerns\CreatesMatchingTest;
use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Input\InputOption;

/**
 * Has the --test option of Laravel, and calls make:widget in the way that --nested names.
 * Like the transformer generator of flugger/laravel-responder, it can also create a model by its full name.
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
            'model' => $this->call('make:model', ['name' => $this->laravel->getNamespace().'Models\Ticket']),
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
        return [['nested', null, InputOption::VALUE_REQUIRED, 'How to call make:widget, or "model" to call make:model']];
    }

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }
}
