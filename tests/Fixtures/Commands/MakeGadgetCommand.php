<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Input\InputOption;

class MakeGadgetCommand extends GeneratorCommand
{
    protected $name = 'make:gadget';

    protected $description = 'Create a new gadget class';

    protected $type = 'Gadget';

    public function handle(): ?bool
    {
        $result = parent::handle();

        if ($result !== false && $this->option('with-widget')) {
            $this->call('make:widget', [
                'name' => $this->getNameInput().'Widget',
            ]);
        }

        return $result;
    }

    protected function getStub(): string
    {
        return __DIR__.'/../stubs/widget.stub';
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\\Gadgets';
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    protected function getOptions(): array
    {
        return [
            ['with-widget', null, InputOption::VALUE_NONE, 'Also generate a companion widget'],
        ];
    }
}
