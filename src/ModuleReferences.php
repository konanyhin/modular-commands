<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use InterNACHI\Modular\Support\ModuleConfig;
use InterNACHI\Modular\Support\ModuleRegistry;
use PhpToken;

/**
 * Stubs of vendor packages name classes and views of the app. This points them to the module that the code is generated in.
 *
 * @internal
 */
final readonly class ModuleReferences
{
    public function __construct(
        private ModuleConfig $module,
        private ModuleRegistry $modules,
        private string $appNamespace,
        private string $appPath,
    ) {}

    /**
     * App\Models\Ticket becomes Modules\Billing\Models\Ticket. Other names stay as they are, also those of a module
     * whose namespace is inside that of the app, such as App\Modules\Billing.
     */
    public function toModule(string $class): string
    {
        return $this->isAppClass($class)
            ? $this->module->qualify(substr($class, strlen($this->appNamespace)))
            : $class;
    }

    public function rewrite(string $code): string
    {
        $tokens = array_values(array_filter(
            PhpToken::tokenize($code),
            static fn (PhpToken $token): bool => ! $token->isIgnorable(),
        ));
        $replacements = [];

        foreach ($tokens as $index => $token) {
            $next = $tokens[$index + 1] ?? null;

            if ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                // A separator follows the shared part of a grouped import, which is not a class.
                if ($next?->is(T_NS_SEPARATOR) !== true && ($tokens[$index - 1] ?? null)?->is(T_NAMESPACE) !== true) {
                    $replacements[$token->pos] = [$token->text, $this->className($token->text)];
                }
            } elseif ($token->is(['view', '\view']) && $next?->is('(') === true) {
                $view = $tokens[$index + 2] ?? null;

                if ($view?->is(T_CONSTANT_ENCAPSED_STRING) === true) {
                    $replacements[$view->pos] = [$view->text, $this->viewName($view->text)];
                }
            }
        }

        foreach (array_reverse($replacements, true) as $position => [$old, $new]) {
            $code = substr_replace($code, $new, $position, strlen($old));
        }

        return $code;
    }

    /**
     * A class that exists nowhere is expected in the module: generators such as backpack:crud create it later.
     */
    private function className(string $name): string
    {
        $class = ltrim($name, '\\');

        if (! $this->isAppClass($class)) {
            return $name;
        }

        $file = '/'.str_replace('\\', '/', substr($class, strlen($this->appNamespace))).'.php';
        $modulePath = rtrim((string) $this->module->namespaces->keys()->first(), '/');

        if (! is_file($modulePath.$file) && is_file($this->appPath.$file)) {
            return $name;
        }

        return ($name === $class ? '' : '\\').$this->toModule($class);
    }

    private function isAppClass(string $class): bool
    {
        return str_starts_with($class, $this->appNamespace)
            && $this->modules->modules()->doesntContain(static fn (ModuleConfig $module): bool => str_starts_with($class, $module->namespace()));
    }

    private function viewName(string $quoted): string
    {
        $view = substr($quoted, 1, -1);
        $file = $this->module->path('resources/views/'.str_replace('.', '/', $view).'.blade.php');

        return is_file($file) ? $quoted[0].$this->module->name.'::'.$view.$quoted[0] : $quoted;
    }
}
