<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use Illuminate\Console\Command;
use Illuminate\Console\GeneratorCommand;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Console\ViewMakeCommand;
use Konanyhin\ModularCommands\Concerns\ModularizeVendorCommand;
use Konanyhin\ModularCommands\Concerns\ModularizeVendorGenerator;
use Konanyhin\ModularCommands\Concerns\ModularizeViewGenerator;
use Konanyhin\ModularCommands\Exceptions\CommandCannotBeModularizedException;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;

final readonly class WrapperClassGenerator
{
    private const string GENERATED_NAMESPACE = 'Konanyhin\\ModularCommands\\Generated';

    /** @var array<int, string> */
    private const array ATTRIBUTE_PREFIXES = [
        'Symfony\\Component\\Console\\Attribute\\',
        'Illuminate\\Console\\Attributes\\',
    ];

    private ClassCache $cache;

    private FinalCommandCloner $cloner;

    public function __construct(
        private Filesystem $files,
        private string $cacheDirectory,
        ?FinalCommandCloner $cloner = null,
    ) {
        $this->cache = new ClassCache($files);
        $this->cloner = $cloner ?? new FinalCommandCloner($files);
    }

    /**
     * @param  class-string  $commandClass
     * @return class-string<Command>
     */
    public function generate(string $commandClass, ?string $commandName = null): string
    {
        $reflection = new ReflectionClass($commandClass);

        if ($reflection->isAnonymous()) {
            throw CommandCannotBeModularizedException::anonymous($commandClass, $commandName);
        }

        if (! $reflection->isSubclassOf(Command::class)) {
            throw CommandCannotBeModularizedException::notLaravelCommand($commandClass, $commandName);
        }

        $traitClass = match (true) {
            is_a($commandClass, ViewMakeCommand::class, true) => ModularizeViewGenerator::class,
            $reflection->isSubclassOf(GeneratorCommand::class) => ModularizeVendorGenerator::class,
            default => ModularizeVendorCommand::class,
        };

        // The copy of a final class holds the path of its file, which changes when every release has its own folder.
        $path = $reflection->isFinal() ? (string) $reflection->getFileName() : '';
        $hash = substr(hash('sha256', implode('|', [
            $commandClass,
            $path,
            $traitClass,
            $this->modificationTimes($commandClass),
            $this->fingerprint($traitClass),
        ])), 0, 16);

        $shortClass = 'Modularized_'.$hash;
        /** @var class-string<Command> $wrapperClass */
        $wrapperClass = self::GENERATED_NAMESPACE.'\\'.$shortClass;

        if (class_exists($wrapperClass, false)) {
            return $wrapperClass;
        }

        $parentReflection = $reflection->isFinal()
            ? new ReflectionClass($this->cloner->clone($reflection, $this->cacheDirectory, $hash, $commandName))
            : $reflection;

        $filePath = rtrim($this->cacheDirectory, '/').'/'.$shortClass.'.php';

        if (! $this->files->exists($filePath)) {
            $this->cache->write($filePath, $this->renderClass($shortClass, $parentReflection, $traitClass, $reflection));
        }

        require_once $filePath;

        return $wrapperClass;
    }

    /**
     * A wrapper must fit the methods that its command inherits, also those from another package.
     *
     * @param  class-string  $commandClass
     */
    private function modificationTimes(string $commandClass): string
    {
        $classes = [$commandClass, ...array_values(class_parents($commandClass)), ...array_values(class_uses_recursive($commandClass))];

        return implode('|', array_map(static function (string $class): string {
            /** @var class-string $class */
            $file = (new ReflectionClass($class))->getFileName();

            return $file !== false && is_file($file) ? (string) filemtime($file) : '';
        }, $classes));
    }

    /**
     * The cached classes outlive an update of this package or of internachi/modularize. They must be generated
     * again when the code they are made from changes, or PHP stops with an incompatible declaration.
     *
     * @param  class-string  $traitClass
     */
    private function fingerprint(string $traitClass): string
    {
        /** @var list<class-string> $classes */
        $classes = [self::class, $traitClass, ...array_values(class_uses_recursive($traitClass))];

        return implode('|', array_map(
            static fn (string $class): string => (string) hash_file('xxh128', (string) (new ReflectionClass($class))->getFileName()),
            $classes,
        ));
    }

    /**
     * @param  ReflectionClass<object>  $parentReflection
     * @param  class-string  $traitClass
     * @param  ReflectionClass<object>  $attributeSource
     */
    private function renderClass(
        string $shortClass,
        ReflectionClass $parentReflection,
        string $traitClass,
        ReflectionClass $attributeSource,
    ): string {
        $parent = '\\'.ltrim($parentReflection->getName(), '\\');
        $trait = '\\'.ltrim($traitClass, '\\');
        $namespace = self::GENERATED_NAMESPACE;
        $attributes = $this->renderAttributes($attributeSource);
        $readonly = $parentReflection->isReadOnly() ? 'readonly ' : '';
        [$aliases, $shims] = $this->renderCompatibilityShims($parentReflection, $traitClass);

        if ($this->findsStubsFromItsOwnFile($parentReflection)) {
            $shims[] = $this->renderStubPathMethod();
        }

        if ($aliases === []) {
            $useStatement = "    use {$trait};";
        } else {
            $aliasBlock = implode("\n", array_map(static fn (string $line): string => '        '.$line, $aliases));
            $useStatement = "    use {$trait} {\n{$aliasBlock}\n    }";
        }

        $body = $shims === []
            ? $useStatement
            : $useStatement."\n\n".implode("\n\n", $shims);

        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            {$attributes}{$readonly}class {$shortClass} extends {$parent}
            {
            {$body}
            }

            PHP;
    }

    /**
     * @param  ReflectionClass<object>  $parentReflection
     * @param  class-string  $traitClass
     * @return array{0: list<string>, 1: list<string>}
     */
    private function renderCompatibilityShims(ReflectionClass $parentReflection, string $traitClass): array
    {
        $aliases = [];
        $shims = [];
        $traitReflection = new ReflectionClass($traitClass);

        foreach ($traitReflection->getMethods() as $traitMethod) {
            $methodName = $traitMethod->getName();

            if (! $parentReflection->hasMethod($methodName)) {
                continue;
            }

            $parentMethod = $parentReflection->getMethod($methodName);

            if (! $this->needsCompatibilityShim($parentMethod, $traitMethod)) {
                continue;
            }

            $aliasName = '__modularize_'.$methodName;
            $aliases[] = sprintf('%s as private %s;', $methodName, $aliasName);
            $shims[] = $this->renderShimMethod($parentMethod, $traitMethod, $aliasName);
        }

        return [$aliases, $shims];
    }

    /**
     * Commands of Filament look for their stubs next to the file of their class, which is the cache for a wrapper.
     *
     * @param  ReflectionClass<object>  $parentReflection
     */
    private function findsStubsFromItsOwnFile(ReflectionClass $parentReflection): bool
    {
        if (! $parentReflection->hasMethod('getDefaultStubPath')) {
            return false;
        }

        $method = $parentReflection->getMethod('getDefaultStubPath');

        return $method->isProtected() && $method->getNumberOfParameters() === 0;
    }

    private function renderStubPathMethod(): string
    {
        return <<<'PHP'
                protected function getDefaultStubPath(): string
                {
                    return (fn (): string => $this->getDefaultStubPath())->call(\app(parent::class));
                }
            PHP;
    }

    private function needsCompatibilityShim(ReflectionMethod $parentMethod, ReflectionMethod $traitMethod): bool
    {
        if ($parentMethod->hasReturnType() && ! $traitMethod->hasReturnType()) {
            return true;
        }

        return $parentMethod->isPublic() && ! $traitMethod->isPublic();
    }

    private function renderShimMethod(
        ReflectionMethod $parentMethod,
        ReflectionMethod $traitMethod,
        string $aliasName,
    ): string {
        $visibility = $parentMethod->isPublic() ? 'public' : 'protected';
        $params = implode(', ', array_map(
            $this->renderParameter(...),
            $traitMethod->getParameters(),
        ));
        $args = implode(', ', array_map(
            static fn (ReflectionParameter $parameter): string => ($parameter->isVariadic() ? '...' : '').'$'.$parameter->getName(),
            $traitMethod->getParameters(),
        ));

        $returnType = $parentMethod->getReturnType();
        $returnSignature = $returnType instanceof ReflectionType ? ': '.$this->renderType($returnType) : '';
        $isVoid = $returnType instanceof ReflectionNamedType && $returnType->getName() === 'void';
        $invocation = sprintf('$this->%s(%s)', $aliasName, $args);
        $statement = $isVoid ? $invocation.';' : 'return '.$invocation.';';

        return <<<PHP
                {$visibility} function {$parentMethod->getName()}({$params}){$returnSignature}
                {
                    {$statement}
                }
            PHP;
    }

    private function renderParameter(ReflectionParameter $parameter): string
    {
        $parts = [];

        $type = $parameter->getType();

        if ($type instanceof ReflectionType) {
            $parts[] = $this->renderType($type);
        }

        $prefix = ($parameter->isPassedByReference() ? '&' : '').($parameter->isVariadic() ? '...' : '');
        $declaration = $prefix.'$'.$parameter->getName();

        if ($parameter->isDefaultValueAvailable()) {
            $declaration .= ' = '.var_export($parameter->getDefaultValue(), true);
        }

        $parts[] = $declaration;

        return implode(' ', $parts);
    }

    private function renderType(ReflectionType $type): string
    {
        if ($type instanceof ReflectionNamedType) {
            $name = $type->isBuiltin() || in_array($type->getName(), ['self', 'static', 'parent'], true)
                ? $type->getName()
                : '\\'.$type->getName();

            if ($type->allowsNull() && ! in_array($name, ['mixed', 'null'], true)) {
                return '?'.$name;
            }

            return $name;
        }

        if ($type instanceof ReflectionUnionType) {
            return implode('|', array_map(
                $this->renderType(...),
                $type->getTypes(),
            ));
        }

        if ($type instanceof ReflectionIntersectionType) {
            return implode('&', array_map(
                $this->renderType(...),
                $type->getTypes(),
            ));
        }

        return 'mixed';
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     */
    private function renderAttributes(ReflectionClass $reflection): string
    {
        $lines = [];

        foreach ($reflection->getAttributes() as $attribute) {
            if (! $this->shouldCopyAttribute($attribute)) {
                continue;
            }

            $arguments = $this->renderAttributeArguments($attribute->getArguments());
            $lines[] = sprintf('#[\\%s(%s)]', ltrim($attribute->getName(), '\\'), $arguments);
        }

        return $lines === [] ? '' : implode("\n", $lines)."\n";
    }

    /**
     * @param  ReflectionAttribute<object>  $attribute
     */
    private function shouldCopyAttribute(ReflectionAttribute $attribute): bool
    {
        $name = $attribute->getName();

        foreach (self::ATTRIBUTE_PREFIXES as $prefix) {
            if (str_starts_with($name, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int|string, mixed>  $arguments
     */
    private function renderAttributeArguments(array $arguments): string
    {
        $parts = [];

        foreach ($arguments as $key => $value) {
            $exported = var_export($value, true);
            $parts[] = is_string($key) ? sprintf('%s: %s', $key, $exported) : $exported;
        }

        return implode(', ', $parts);
    }
}
