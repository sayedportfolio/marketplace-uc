<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use App\Services\MilestoneService;
use App\Helpers\MilestoneNavigationHelper;

class MilestoneBladeServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register milestone-aware Blade directives
        $this->registerMilestoneDirectives();
    }

    /**
     * Register milestone-specific Blade directives
     */
    protected function registerMilestoneDirectives(): void
    {
        // @milestone(n) - Show content only if current milestone is n or higher
        Blade::directive('milestone', function ($expression) {
            return "<?php if(app('" . MilestoneService::class . "')->getCurrentMilestone()['number'] ?? 1 >= {$expression}): ?>";
        });

        Blade::directive('endmilestone', function () {
            return '<?php endif; ?>';
        });

        // @feature('feature-id') - Show content only if feature is available
        Blade::directive('feature', function ($expression) {
            return "<?php if(app('" . MilestoneService::class . "')->isFeatureAvailable({$expression})): ?>";
        });

        Blade::directive('endfeature', function () {
            return '<?php endif; ?>';
        });

        // @navigation('item') - Show navigation only if enabled
        Blade::directive('navigation', function ($expression) {
            return "<?php if(app('" . MilestoneNavigationHelper::class . "')->isNavigationVisible({$expression})): ?>";
        });

        Blade::directive('endnavigation', function () {
            return '<?php endif; ?>';
        });

        // @milestonemode - Show content only in milestone mode
        Blade::directive('milestonemode', function () {
            return "<?php if(app('" . MilestoneService::class . "')->isMilestoneMode()): ?>";
        });

        Blade::directive('endmilestonemode', function () {
            return '<?php endif; ?>';
        });

        // @currentmilestone - Display current milestone info
        Blade::directive('currentmilestone', function ($expression = null) {
            if ($expression) {
                return "<?php echo app('" . MilestoneService::class . "')->getCurrentMilestone()[{$expression}] ?? ''; ?>";
            }
            return "<?php echo app('" . MilestoneService::class . "')->getCurrentMilestone()['name'] ?? 'Unknown'; ?>";
        });

        // @milestoneprogress - Access milestone progress data
        Blade::directive('milestoneprogress', function ($expression = null) {
            if ($expression) {
                return "<?php \$progress = app('" . MilestoneNavigationHelper::class . "')->getMilestoneProgress(); echo \$progress[{$expression}] ?? ''; ?>";
            }
            return "<?php \$progress = app('" . MilestoneNavigationHelper::class . "')->getMilestoneProgress(); ?>";
        });

        // @milestoneinfo - Display milestone information box
        Blade::directive('milestoneinfo', function () {
            return '<?php echo view("components.milestone-info")->render(); ?>';
        });

        // @milestonefeatures - List current milestone features
        Blade::directive('milestonefeatures', function () {
            return "<?php \$features = app('" . MilestoneService::class . "')->getCurrentFeatures(); ?>";
        });

        // @ifmilestone(n) - Conditional for specific milestone
        Blade::directive('ifmilestone', function ($expression) {
            return "<?php if(app('" . MilestoneService::class . "')->getCurrentMilestone()['number'] ?? 1 == {$expression}): ?>";
        });

        Blade::directive('endifmilestone', function () {
            return '<?php endif; ?>';
        });

        // @milestonebadge - Display milestone badge
        Blade::directive('milestonebadge', function ($expression = null) {
            $class = $expression ?: "'badge badge-primary'";
            return "<?php echo '<span class=' . {$class} . '>Milestone ' . (app('" . MilestoneService::class . "')->getCurrentMilestone()['number'] ?? 1) . '</span>'; ?>";
        });
    }
}
