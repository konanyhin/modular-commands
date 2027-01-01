<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use InvalidArgumentException;

final class ModularCommandRegistry
{
    /** @var list<string> */
    private const array LARAVEL_DEFAULTS = [
        'make:class',
        'make:config',
        'make:enum',
        'make:interface',
        'make:job-middleware',
        'make:scope',
        'make:trait',
        'make:view',
    ];

    /** @var array<string, bool> name => whether the command is expected to exist */
    private array $commands = [];

    private bool $strict = false;

    /**
     * @param  string|array<int, string>  $commands
     */
    public function register(string|array $commands): self
    {
        $names = is_string($commands) ? [$commands] : $commands;

        foreach ($names as $name) {
            $normalized = trim($name);

            if ($normalized === '') {
                throw new InvalidArgumentException('Command name must not be empty.');
            }

            $this->commands[$normalized] = true;
        }

        return $this;
    }

    /**
     * Registers the generators of Laravel that internachi/modular does not cover.
     * Older Laravel versions lack some of them, so a missing one is never reported.
     */
    public function registerLaravelDefaults(): self
    {
        foreach (self::LARAVEL_DEFAULTS as $name) {
            $this->commands[$name] ??= false;
        }

        return $this;
    }

    /**
     * In strict mode a registered command that does not exist throws instead of being skipped.
     */
    public function strict(bool $strict = true): self
    {
        $this->strict = $strict;

        return $this;
    }

    public function isStrict(): bool
    {
        return $this->strict;
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return array_keys($this->commands);
    }

    public function has(string $command): bool
    {
        return isset($this->commands[trim($command)]);
    }

    /**
     * Whether a command was registered by name, and not only as one of the Laravel defaults.
     */
    public function isExpected(string $command): bool
    {
        return $this->commands[trim($command)] ?? false;
    }

    public function clear(): void
    {
        $this->commands = [];
    }
}
