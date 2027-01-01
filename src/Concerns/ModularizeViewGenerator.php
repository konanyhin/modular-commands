<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Concerns;

use Illuminate\Foundation\Console\ViewMakeCommand;
use InterNACHI\Modular\Support\ModuleConfig;

/**
 * Laravel's make:view writes its test itself instead of calling make:test.
 *
 * @mixin ViewMakeCommand
 */
trait ModularizeViewGenerator
{
    use ModularizeVendorGenerator;

    protected function getTestPath()
    {
        $path = parent::getTestPath();
        $module = $this->module();

        return $module instanceof ModuleConfig ? $this->moveIntoModule($path, $module) : $path;
    }

    protected function testNamespace()
    {
        $namespace = parent::testNamespace();
        $module = $this->module();

        return $module instanceof ModuleConfig ? $module->qualify($namespace) : $namespace;
    }

    protected function testViewName()
    {
        $view = parent::testViewName();
        $module = $this->module();

        return $module instanceof ModuleConfig ? "{$module->name}::{$view}" : $view;
    }
}
