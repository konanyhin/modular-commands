<?php

declare(strict_types=1);

use Konanyhin\ModularCommands\ModularCommandRegistry;

it('registers a single command name', function (): void {
    // Arrange
    $registry = new ModularCommandRegistry;

    // Act
    $registry->register('make:widget');

    // Assert
    expect($registry->all())->toBe(['make:widget'])
        ->and($registry->has('make:widget'))->toBeTrue()
        ->and($registry->has('make:other'))->toBeFalse();
});

it('registers multiple command names at once', function (): void {
    // Arrange
    $registry = new ModularCommandRegistry;

    // Act
    $registry->register(['make:widget', 'make:gadget']);

    // Assert
    expect($registry->all())->toBe(['make:widget', 'make:gadget']);
});

it('accumulates registrations across multiple calls and deduplicates preserving order', function (): void {
    // Arrange
    $registry = new ModularCommandRegistry;

    // Act
    $result = $registry
        ->register('make:widget')
        ->register(['make:gadget', 'make:widget', 'vendor:greet']);

    // Assert
    expect($result)->toBe($registry)
        ->and($registry->all())->toBe(['make:widget', 'make:gadget', 'vendor:greet']);
});

it('trims surrounding whitespace on registered command names', function (): void {
    // Arrange
    $registry = new ModularCommandRegistry;

    // Act
    $registry->register('  make:widget  ');

    // Assert
    expect($registry->all())->toBe(['make:widget'])
        ->and($registry->has('make:widget'))->toBeTrue();
});

it('rejects empty or whitespace-only command names', function (string $invalid): void {
    // Arrange
    $registry = new ModularCommandRegistry;

    // Act & Assert
    expect(fn (): ModularCommandRegistry => $registry->register($invalid))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'empty string' => [''],
    'spaces only' => ['   '],
]);

it('clears all registered commands', function (): void {
    // Arrange
    $registry = new ModularCommandRegistry;
    $registry->register(['make:widget', 'make:gadget']);

    // Act
    $registry->clear();

    // Assert
    expect($registry->all())->toBe([])
        ->and($registry->has('make:widget'))->toBeFalse();
});
