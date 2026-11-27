<?php

namespace Botble\RealEstate\Providers;

use Botble\RealEstate\Commands\ImportFrontendImagesCommand;
use Botble\RealEstate\Commands\RenewPropertiesCommand;
use Botble\RealEstate\Commands\RestoreProductionDbCommand;
use Botble\RealEstate\Commands\SeedDemoImagesCommand;
use Botble\RealEstate\Commands\SyncFrontendMediaCommand;
use Illuminate\Support\ServiceProvider;

class CommandServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->commands([
            ImportFrontendImagesCommand::class,
            RenewPropertiesCommand::class,
            RestoreProductionDbCommand::class,
            SeedDemoImagesCommand::class,
            SyncFrontendMediaCommand::class,
        ]);
    }
}
