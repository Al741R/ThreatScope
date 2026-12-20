<?php

namespace App\Providers;

use App\Repositories\Contracts\AssetRepositoryInterface;
use App\Repositories\EloquentAssetRepository;
use App\Services\Cvss\Cve5CvssStrategy;
use App\Services\Cvss\CvssScoreExtractor;
use App\Services\Cvss\LegacyCvssStrategy;
use App\Services\Cvss\Nvd2CvssStrategy;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repository Pattern: controllers ask for the interface,
        // Laravel hands them the Eloquent (MySQL) implementation.
        $this->app->bind(AssetRepositoryInterface::class, EloquentAssetRepository::class);

        // Strategy Pattern: the CVSS strategies, in the order they are tried.
        $this->app->singleton(CvssScoreExtractor::class, fn () => new CvssScoreExtractor(
            new Cve5CvssStrategy,
            new Nvd2CvssStrategy,
            new LegacyCvssStrategy,
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
