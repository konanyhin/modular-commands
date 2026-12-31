<?php

declare(strict_types=1);

use Konanyhin\ModularCommands\ModularCommandsServiceProvider;

it('registers the service provider', function (): void {
    // Arrange
    $app = $this->app;

    // Act
    $provider = $app->getProvider(ModularCommandsServiceProvider::class);

    // Assert
    expect($provider)->toBeInstanceOf(ModularCommandsServiceProvider::class);
});
