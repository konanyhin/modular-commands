<?php

declare(strict_types=1);

use Konanyhin\ModularCommands\Facades\ModularCommand;

it('mirrors a non-app root namespace and a project-relative path inside the module', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    config()->set('probe.directory', 'tests/Probes');
    ModularCommand::register('make:probe');

    // Act
    $this->artisan('make:probe', ['name' => 'Payment', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($modulePath.'/tests/Probes/Payment.php')->toBeFile()
        ->and(file_get_contents($modulePath.'/tests/Probes/Payment.php'))
        ->toContain('namespace Modules\\Billing\\Tests\\Probes;');
});

it('leaves a path that is already inside the module untouched', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    config()->set('probe.directory', $modulePath.'/custom');
    ModularCommand::register('make:probe');

    // Act
    $this->artisan('make:probe', ['name' => 'Payment', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($modulePath.'/custom/Payment.php')->toBeFile();
});

it('leaves a path outside the project untouched', function (): void {
    // Arrange
    $this->createTestModule('billing', 'Modules\\Billing\\');
    $directory = sys_get_temp_dir().'/modular-commands-'.bin2hex(random_bytes(4));
    $this->trackPathForCleanup($directory);
    config()->set('probe.directory', $directory);
    ModularCommand::register('make:probe');

    // Act
    $this->artisan('make:probe', ['name' => 'Payment', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect($directory.'/Payment.php')->toBeFile();
});

it('keeps a class outside the module namespace in its own namespace', function (): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    config()->set('probe.directory', 'tests/Probes');
    ModularCommand::register('make:probe');

    // Act
    $this->artisan('make:probe', ['name' => 'Tests\\Probes\\Payment', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect(file_get_contents($modulePath.'/tests/Probes/Payment.php'))->toContain('namespace Tests\\Probes;');
});

it('changes the full name of an app class to the namespace of the module', function (string $namespace): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', $namespace);
    ModularCommand::register('make:widget');

    // Act
    $this->artisan('make:widget', ['name' => 'App\\Models\\Role', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect(file_get_contents($modulePath.'/src/Models/Role.php'))->toContain("namespace {$namespace}Models;");
})->with(['Modules\\Billing\\', 'App\\Modules\\Billing\\']);

it('keeps the full name of a class of the module', function (string $namespace): void {
    // Arrange
    $modulePath = $this->createTestModule('billing', $namespace);
    ModularCommand::register('make:widget');

    // Act
    $this->artisan('make:widget', ['name' => $namespace.'Models\\Role', '--module' => 'billing'])->assertSuccessful();

    // Assert
    expect(file_get_contents($modulePath.'/src/Models/Role.php'))->toContain("namespace {$namespace}Models;");
})->with(['Modules\\Billing\\', 'App\\Modules\\Billing\\']);
