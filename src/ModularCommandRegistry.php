<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use InvalidArgumentException;

final class ModularCommandRegistry
{
    /** @var array<string, true> */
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

    public function clear(): void
    {
        $this->commands = [];
    }
}
