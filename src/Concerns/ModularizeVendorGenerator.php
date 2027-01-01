<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Concerns;

use Illuminate\Console\GeneratorCommand;
use InterNACHI\Modular\Support\ModuleConfig;
use InterNACHI\Modularize\ModularizeGeneratorCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Extends the upstream trait to cope with vendor generators that were not written with modules in mind:
 * custom root namespaces, files outside `app/`, and nested calls to commands without a --module option.
 *
 * @mixin GeneratorCommand
 */
trait ModularizeVendorGenerator
{
    use ModularizeGeneratorCommand;

    /**
     * @param  Command|string  $command
     * @param  array<string, mixed>  $arguments
     */
    public function call($command, array $arguments = [])
    {
        $module = $this->option('module');

        if (! is_string($module) || $module === '') {
            return parent::call($command, $arguments);
        }

        $target = $this->resolveCommand($command);

        if ($target->getDefinition()->hasOption('module')) {
            $arguments['--module'] = $module;
        } elseif ($target instanceof GeneratorCommand) {
            $this->components->warn(sprintf(
                '[%s] does not support --module, so its files are not generated in the [%s] module.',
                $target->getName(),
                $module,
            ));
        }

        return parent::call($command, $arguments);
    }

    /**
     * Mirrors the application layout inside the module: `App\DTOs` becomes `Modules\Billing\DTOs`
     * and `Tests\Browser` becomes `Modules\Billing\Tests\Browser`.
     *
     * @param  string  $rootNamespace
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        $namespace = trim((string) parent::getDefaultNamespace($rootNamespace), '\\');
        $module = $this->module();

        if (! $module instanceof ModuleConfig || str_starts_with($namespace.'\\', $module->namespace())) {
            return $namespace;
        }

        $relative = $this->withoutNamespace($namespace.'\\', $this->laravel->getNamespace());

        return rtrim($module->qualify($relative), '\\');
    }

    /**
     * @param  string  $name
     */
    protected function getPath($name)
    {
        $module = $this->module();

        if (! $module instanceof ModuleConfig) {
            return parent::getPath($name);
        }

        return $this->moveIntoModule(parent::getPath($this->toApplicationClass($name, $module)), $module);
    }

    /**
     * @param  string  $name
     */
    protected function buildClass($name)
    {
        $class = parent::buildClass($name);
        $module = $this->module();
        $view = $this->generatedView();

        if (! $module instanceof ModuleConfig || $view === null) {
            return $class;
        }

        return str_replace(
            ["'{$view}'", "\"{$view}\""],
            ["'{$module->name}::{$view}'", "\"{$module->name}::{$view}\""],
            $class,
        );
    }

    /**
     * Moves the view only when its name is known: the generated class must refer to it by its module name.
     *
     * @param  string  $path
     */
    protected function viewPath($path = '')
    {
        $module = $this->module();

        if (! $module instanceof ModuleConfig || $this->generatedView() === null) {
            return parent::viewPath($path);
        }

        return $module->path('resources/views/'.$path);
    }

    /**
     * Generators that also create a view name it in getView(), like Laravel's make:component.
     */
    private function generatedView(): ?string
    {
        $view = method_exists($this, 'getView') ? $this->getView() : null;

        return is_string($view) ? $view : null;
    }

    /**
     * Vendor getPath() implementations expect a class in their own root namespace, so give them one.
     */
    private function toApplicationClass(string $name, ModuleConfig $module): string
    {
        if (! str_starts_with($name, $module->namespace())) {
            return $name;
        }

        $relative = $this->withoutNamespace($name, $module->namespace());
        $applicationNamespace = $this->laravel->getNamespace();
        $rootNamespace = trim((string) $this->rootNamespace(), '\\').'\\';

        if (str_starts_with($rootNamespace, $applicationNamespace)) {
            return $applicationNamespace.$relative;
        }

        return str_starts_with($relative, $rootNamespace) ? $relative : $rootNamespace.$relative;
    }

    private function moveIntoModule(string $path, ModuleConfig $module): string
    {
        $path = str_replace('\\', '/', $path);
        $basePath = $this->asDirectory($this->laravel->basePath());

        // Some vendors return a path relative to the project root.
        if (! str_starts_with($path, '/') && preg_match('#^[A-Za-z]:/#', $path) !== 1) {
            $path = $basePath.$path;
        }

        $modulesPath = $this->asDirectory(dirname($module->path()));

        if (str_starts_with($path, $modulesPath)) {
            return $path;
        }

        $directories = [
            $this->asDirectory($this->laravel->path()) => $this->asDirectory((string) $module->namespaces->keys()->first()),
            $basePath => $this->asDirectory($module->path()),
        ];

        foreach ($directories as $applicationDirectory => $moduleDirectory) {
            if (str_starts_with($path, $applicationDirectory)) {
                return $moduleDirectory.ltrim(substr($path, strlen($applicationDirectory)), '/');
            }
        }

        return $path;
    }

    private function withoutNamespace(string $name, string $namespace): string
    {
        return str_starts_with($name, $namespace) ? substr($name, strlen($namespace)) : $name;
    }

    private function asDirectory(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/').'/';
    }
}
