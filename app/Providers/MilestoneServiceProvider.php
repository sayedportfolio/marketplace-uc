<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\MilestoneService;
use App\Services\MilestoneBuildService;
use App\Services\MilestoneDependencyResolver;
use App\Services\MilestoneConfigValidator;
use App\Helpers\MilestoneNavigationHelper;
use App\Console\Commands\MilestoneCommand;

class MilestoneServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register milestone services as singletons
        $this->app->singleton(MilestoneService::class, function ($app) {
            return new MilestoneService();
        });

        $this->app->singleton(MilestoneBuildService::class, function ($app) {
            return new MilestoneBuildService($app->make(MilestoneService::class));
        });

        $this->app->singleton(MilestoneDependencyResolver::class, function ($app) {
            return new MilestoneDependencyResolver();
        });

        $this->app->singleton(MilestoneConfigValidator::class, function ($app) {
            return new MilestoneConfigValidator();
        });

        $this->app->singleton(MilestoneNavigationHelper::class, function ($app) {
            return new MilestoneNavigationHelper($app->make(MilestoneService::class));
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register console commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                MilestoneCommand::class,
            ]);
        }

        // Publish configuration
        $this->publishes([
            __DIR__.'/../../config/milestones.php' => config_path('milestones.php'),
        ], 'milestone-config');

        // Register view composers for milestone data
        view()->composer('*', function ($view) {
            $milestoneService = app(MilestoneService::class);
            $navigationHelper = app(MilestoneNavigationHelper::class);

            if ($milestoneService->isMilestoneMode()) {
                $view->with([
                    'isMilestoneMode' => true,
                    'currentMilestone' => $milestoneService->getCurrentMilestone(),
                    'milestoneNavigation' => $navigationHelper->getMilestoneNavigation(),
                    'milestoneProgress' => $navigationHelper->getMilestoneProgress(),
                ]);
            } else {
                $view->with([
                    'isMilestoneMode' => false,
                ]);
            }
        });
    }
}
