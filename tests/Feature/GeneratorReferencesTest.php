<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Konanyhin\ModularCommands\Facades\ModularCommand;

beforeEach(function (): void {
    $this->modulePath = $this->createTestModule('billing', 'Modules\\Billing\\');
    ModularCommand::register('make:desk');

    foreach (['app/Desk.php', 'app/Models/Ticket.php', 'resources/views/admin'] as $path) {
        $this->trackPathForCleanup($this->app->basePath($path));
    }

    $this->write = function (string $path): void {
        $files = new Filesystem;
        $files->ensureDirectoryExists(dirname($path));
        $files->put($path, '');
    };
    $this->generate = function (?string $module = 'billing'): string {
        $this->artisan('make:desk', array_filter(['name' => 'Desk', '--module' => $module]))->assertSuccessful();

        return (string) file_get_contents($module === null ? $this->app->basePath('app/Desk.php') : $this->modulePath.'/src/Desk.php');
    };
});

it('refers to a class of the module', function (bool $alsoInApp): void {
    // Arrange
    ($this->write)($this->modulePath.'/src/Models/Ticket.php');

    if ($alsoInApp) {
        ($this->write)($this->app->basePath('app/Models/Ticket.php'));
    }

    // Act
    $class = ($this->generate)();

    // Assert
    expect($class)->toContain('$model = \\Modules\\Billing\\Models\\Ticket::class;');
})->with(['only in the module' => [false], 'in the module and the app' => [true]]);

it('keeps a class that only the app has', function (): void {
    // Arrange
    ($this->write)($this->app->basePath('app/Models/Ticket.php'));

    // Act
    $class = ($this->generate)();

    // Assert
    expect($class)->toContain('$model = \\App\\Models\\Ticket::class;');
});

it('expects a class that does not exist yet in the module', function (): void {
    // Act
    $class = ($this->generate)();

    // Assert
    expect($class)->toContain('use Modules\\Billing\\Http\\Requests\\TicketRequest;');
});

it('changes only names of classes, not comments, strings and grouped imports', function (): void {
    // Act
    $class = ($this->generate)();

    // Assert
    expect($class)->toContain('@see App\\Models\\Ticket')
        ->toContain("\$text = 'App\\Models\\Ticket';")
        ->toContain('use App\\Models\\{Comment, Label};');
});

it('refers to a view of the module by its module name', function (): void {
    // Arrange
    ($this->write)($this->modulePath.'/resources/views/admin/ticket.blade.php');

    // Act
    $class = ($this->generate)();

    // Assert
    expect($class)->toContain("view('billing::admin.ticket')");
});

it('keeps a view that the module does not have', function (): void {
    // Act
    $class = ($this->generate)();

    // Assert
    expect($class)->toContain("view('admin.ticket')");
});

it('changes nothing without --module', function (): void {
    // Arrange
    ($this->write)($this->modulePath.'/src/Models/Ticket.php');
    ($this->write)($this->modulePath.'/resources/views/admin/ticket.blade.php');

    // Act
    $class = ($this->generate)(null);

    // Assert
    expect($class)->toContain('use App\\Http\\Requests\\TicketRequest;')
        ->toContain('$model = \\App\\Models\\Ticket::class;')
        ->toContain("view('admin.ticket')");
});

it('keeps the classes of modules when their namespace is inside that of the app', function (): void {
    // Arrange
    $this->createTestModule('orders', 'App\\Modules\\Orders\\');
    $this->createTestModule('billing', 'App\\Modules\\Billing\\');

    // Act
    $class = ($this->generate)();

    // Assert
    expect($class)->toContain('use App\\Modules\\Billing\\Events\\InvoicePaid;')
        ->toContain('use App\\Modules\\Orders\\Events\\OrderPlaced;')
        ->toContain('use App\\Modules\\Billing\\Http\\Requests\\TicketRequest;');
});
