<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Pac\Contracts\PacServiceInterface;
use App\Services\Pac\Finkok\FinkokPacService;
use App\Services\Pac\Finkok\FinkokSettingsFactory;
use Illuminate\Support\ServiceProvider;
use PhpCfdi\Finkok\FinkokSettings;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            FinkokSettings::class,
            fn (): FinkokSettings => FinkokSettingsFactory::make(),
        );

        $this->app->bind(PacServiceInterface::class, FinkokPacService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
