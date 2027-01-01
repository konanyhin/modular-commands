<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Konanyhin\ModularCommands\Exceptions\CommandCannotBeModularizedException;
use PhpToken;
use ReflectionClass;

final readonly class FinalCommandCloner
{
    public function __construct(
        private Filesystem $files,
    ) {}

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return class-string<Command>
     */
    public function clone(
        ReflectionClass $reflection,
        string $cacheDirectory,
        string $hash,
        ?string $commandName = null,
    ): string {
        $fileName = $reflection->getFileName();

        if ($fileName === false || ! $this->files->exists($fileName)) {
            throw CommandCannotBeModularizedException::unreadableSource($reflection->getName(), $commandName);
        }

        $namespace = $reflection->getNamespaceName();
        $clonedShortClass = 'ModularizedBase_'.$hash;
        /** @var class-string<Command> $clonedClass */
        $clonedClass = $namespace !== '' ? $namespace.'\\'.$clonedShortClass : $clonedShortClass;

        if (class_exists($clonedClass, false)) {
            return $clonedClass;
        }

        $filePath = rtrim($cacheDirectory, '/').'/'.$clonedShortClass.'.php';

        $this->files->ensureDirectoryExists($cacheDirectory);

        if (! $this->files->exists($filePath)) {
            $source = $this->files->get($fileName);
            $rewritten = $this->rewriteSource($source, $reflection->getShortName(), $clonedShortClass, $fileName);
            $this->files->replace($filePath, $rewritten);
        }

        require_once $filePath;

        return $clonedClass;
    }

    private function rewriteSource(
        string $source,
        string $originalShortName,
        string $clonedShortName,
        string $originalFilePath,
    ): string {
        $tokens = array_values(PhpToken::tokenize($source));
        $count = count($tokens);
        $output = '';

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if ($token->is(T_DIR)) {
                $output .= var_export(dirname($originalFilePath), true);

                continue;
            }

            if ($token->is(T_FILE)) {
                $output .= var_export($originalFilePath, true);

                continue;
            }

            if ($token->is(T_FINAL) && $this->precedesClassOrMethod($tokens, $i)) {
                if ($i + 1 < $count && $tokens[$i + 1]->is(T_WHITESPACE)) {
                    $i++;
                }

                continue;
            }

            if ($token->is(T_CLASS) && ! $this->isDoubleColonOrNew($tokens, $i)) {
                $output .= $token->text;

                $nameIndex = $this->nextNonWhitespaceIndex($tokens, $i + 1);
                if ($nameIndex !== null && $tokens[$nameIndex]->is(T_STRING) && $tokens[$nameIndex]->text === $originalShortName) {
                    for ($j = $i + 1; $j < $nameIndex; $j++) {
                        $output .= $tokens[$j]->text;
                    }

                    $output .= $clonedShortName;
                    $i = $nameIndex;
                }

                continue;
            }

            $output .= $token->text;
        }

        return $output;
    }

    /**
     * @param  array<int, PhpToken>  $tokens
     */
    private function precedesClassOrMethod(array $tokens, int $finalIndex): bool
    {
        $count = count($tokens);

        for ($j = $finalIndex + 1; $j < $count; $j++) {
            $next = $tokens[$j];

            if ($next->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_READONLY, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_ABSTRACT])) {
                continue;
            }

            return $next->is([T_CLASS, T_FUNCTION]);
        }

        return false;
    }

    /**
     * @param  array<int, PhpToken>  $tokens
     */
    private function isDoubleColonOrNew(array $tokens, int $classIndex): bool
    {
        for ($j = $classIndex - 1; $j >= 0; $j--) {
            $prev = $tokens[$j];

            if ($prev->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                continue;
            }

            return $prev->is([T_DOUBLE_COLON, T_NEW]);
        }

        return false;
    }

    /**
     * @param  array<int, PhpToken>  $tokens
     */
    private function nextNonWhitespaceIndex(array $tokens, int $start): ?int
    {
        $count = count($tokens);

        for ($j = $start; $j < $count; $j++) {
            if (! $tokens[$j]->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                return $j;
            }
        }

        return null;
    }
}
