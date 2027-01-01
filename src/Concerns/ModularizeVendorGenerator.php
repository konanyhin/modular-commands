<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Concerns;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use InterNACHI\Modular\Support\ModuleConfig;
use InterNACHI\Modular\Support\ModuleRegistry;
use InterNACHI\Modularize\ModularizeGeneratorCommand;
use Konanyhin\ModularCommands\ModuleReferences;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;

/**
 * Extends the upstream trait to cope with vendor generators that were not written with modules in mind:
 * custom root namespaces, files outside `app/`, and nested calls to commands without a --module option.
 *
 * @mixin GeneratorCommand
 */
trait ModularizeVendorGenerator
{
    use ModularizeGeneratorCommand {
        qualifyClass as private qualifyClassInModule;
    }

    /**
     * @param  Command|string  $command
     * @param  array<string, mixed>  $arguments
     */
    public function call($command, array $arguments = [])
    {
        return parent::call(...$this->withModule($command, $arguments));
    }

    /**
     * @param  Command|string  $command
     * @param  array<string, mixed>  $arguments
     */
    public function callSilent($command, array $arguments = [])
    {
        return parent::callSilent(...$this->withModule($command, $arguments));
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
    protected function qualifyClass($name)
    {
        /** @var string $class */
        $class = $this->qualifyClassInModule($name);
        $module = $this->module();

        return $module instanceof ModuleConfig ? $this->references($module)->toModule($class) : $class;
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

        if (! $module instanceof ModuleConfig) {
            return $class;
        }

        $view = $this->generatedView();

        if ($view !== null) {
            $class = str_replace(
                ["'{$view}'", "\"{$view}\""],
                ["'{$module->name}::{$view}'", "\"{$module->name}::{$view}\""],
                $class,
            );
        }

        return $this->references($module)->rewrite($class);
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
     * Laravel names the test after the path of the class inside app/, so give it that path.
     *
     * @param  string  $path
     */
    protected function handleTestCreation($path): bool
    {
        $module = $this->module();

        if ($module instanceof ModuleConfig) {
            $path = Str::replaceStart(
                $this->asDirectory((string) $module->namespaces->keys()->first()),
                $this->asDirectory($this->laravel->path()),
                str_replace('\\', '/', $path),
            );
        }

        return parent::handleTestCreation($path);
    }

    private function references(ModuleConfig $module): ModuleReferences
    {
        return new ModuleReferences(
            $module,
            $this->laravel->make(ModuleRegistry::class),
            $this->laravel->getNamespace(),
            $this->laravel->path(),
        );
    }

    /**
     * Adds --module to a command that is called from this one.
     *
     * @param  array<string, mixed>  $arguments
     * @return array{Command|string, array<string, mixed>}
     */
    private function withModule(Command|string $command, array $arguments): array
    {
        $module = $this->option('module');

        if (! is_string($module) || $module === '') {
            return [$command, $arguments];
        }

        $target = $this->resolveCommand($command);

        if (! $target->getDefinition()->hasOption('module')) {
            // A command that is called by its class may be registered by name with a --module option.
            $registered = $this->findRegistered($target);

            if (! $registered instanceof Command) {
                $this->warnAboutIgnoredModule($target, $module);

                return [$command, $arguments];
            }

            $command = $registered;
        }

        $config = $this->module();

        // Generators such as the transformer of flugger/laravel-responder create a model by its full name.
        if ($config instanceof ModuleConfig && is_string($arguments['name'] ?? null)) {
            $arguments['name'] = $this->references($config)->toModule($arguments['name']);
        }

        return [$command, [...$arguments, '--module' => $module]];
    }

    private function findRegistered(Command $command): ?Command
    {
        $application = $this->getApplication();
        $name = (string) $command->getName();

        if (! $application instanceof Application || ! $application->has($name)) {
            return null;
        }

        $registered = $application->get($name);

        return $registered->getDefinition()->hasOption('module') ? $registered : null;
    }

    private function warnAboutIgnoredModule(Command $command, string $module): void
    {
        if ($command instanceof GeneratorCommand) {
            $this->components->warn(sprintf(
                '[%s] does not support --module, so its files are not generated in the [%s] module.',
                $command->getName(),
                $module,
            ));
        }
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
     * Some vendors pass a Stringable, and return one as the path.
     */
    private function toApplicationClass(string|Stringable $name, ModuleConfig $module): string
    {
        $name = (string) $name;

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

    private function moveIntoModule(string|Stringable $path, ModuleConfig $module): string
    {
        $path = str_replace('\\', '/', (string) $path);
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
