<?php

namespace App\Providers;

use App\Services\R6Data\ImportManager;
use App\Services\R6Data\Importers\JsonProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            ImportManager::class,
            function ($app) {
                return new ImportManager([
                    $app->make(JsonProvider::class),
                ]);
            }
        );
    }

    public function boot(): void
    {
        //
    }
}