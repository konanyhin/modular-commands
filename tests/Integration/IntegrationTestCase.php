<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Integration;

use Inertia\ServiceProvider as InertiaServiceProvider;
use InterNACHI\Modular\Support\ModularServiceProvider;
use Knuckles\Scribe\ScribeServiceProvider;
use Konanyhin\ModularCommands\ModularCommandsServiceProvider;
use Konanyhin\ModularCommands\Tests\TestCase;
use Laravel\Dusk\DuskServiceProvider;
use Laravel\Folio\FolioServiceProvider;
use Laravel\Mcp\Server\McpServiceProvider;
use Laravel\Pennant\PennantServiceProvider;
use LaravelJsonApi\Laravel\ServiceProvider as JsonApiServiceProvider;
use Livewire\LivewireServiceProvider;
use Livewire\Volt\VoltServiceProvider;
use Lorisleiva\Actions\ActionServiceProvider;
use Maatwebsite\Excel\ExcelServiceProvider;
use OwenIt\Auditing\AuditingServiceProvider;
use Rappasoft\LaravelLivewireTables\LaravelLivewireTablesServiceProvider;
use Rebing\GraphQL\GraphQLServiceProvider;
use Spatie\Fractal\FractalServiceProvider;
use Spatie\LaravelData\LaravelDataServiceProvider;
use Spatie\LaravelSettings\LaravelSettingsServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Spatie\ViewModels\Providers\ViewModelsServiceProvider;
use WendellAdriel\ValidatedDTO\Providers\ValidatedDTOServiceProvider;
use Worksome\RequestFactories\RequestFactoriesServiceProvider;

abstract class IntegrationTestCase extends TestCase
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ModularServiceProvider::class,
            LivewireServiceProvider::class,
            LaravelDataServiceProvider::class,
            ViewModelsServiceProvider::class,
            FractalServiceProvider::class,
            LaravelSettingsServiceProvider::class,
            PermissionServiceProvider::class,
            DuskServiceProvider::class,
            FolioServiceProvider::class,
            PennantServiceProvider::class,
            VoltServiceProvider::class,
            McpServiceProvider::class,
            InertiaServiceProvider::class,
            ExcelServiceProvider::class,
            ActionServiceProvider::class,
            GraphQLServiceProvider::class,
            JsonApiServiceProvider::class,
            AuditingServiceProvider::class,
            RequestFactoriesServiceProvider::class,
            ScribeServiceProvider::class,
            ValidatedDTOServiceProvider::class,
            LaravelLivewireTablesServiceProvider::class,
            ModularCommandsServiceProvider::class,
        ];
    }
}
