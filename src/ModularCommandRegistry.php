<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use InvalidArgumentException;

final class ModularCommandRegistry
{
    /** @var array<string, true> */
    private array $commands = [];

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
