<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\MilestoneService;
use App\Helpers\MilestoneNavigationHelper;
use Illuminate\Support\Facades\View;

class MilestoneNavigationMiddleware
{
    protected $milestoneService;
    protected $navigationHelper;

    public function __construct(MilestoneService $milestoneService, MilestoneNavigationHelper $navigationHelper)
    {
        $this->milestoneService = $milestoneService;
        $this->navigationHelper = $navigationHelper;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip middleware if milestone mode is disabled
        if (!$this->milestoneService->isMilestoneMode()) {
            return $next($request);
        }

        // Check if current route is accessible in current milestone
        $routeName = $request->route()->getName();
        
        if ($routeName && !$this->navigationHelper->canAccessRoute($routeName)) {
            // Route not available in current milestone
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Feature not available in current milestone',
                    'milestone' => $this->milestoneService->getCurrentMilestone()['name'],
                    'available_in' => $this->getFeatureAvailableInMilestone($routeName)
                ], 404);
            }

            // For web requests, redirect to dashboard with message
            return redirect()->route('dashboard')
                ->with('warning', 'This feature is not available in the current milestone.');
        }

        // Share milestone navigation data with all views
        $this->shareNavigationData();

        return $next($request);
    }

    /**
     * Share milestone navigation data with views
     */
    protected function shareNavigationData(): void
    {
        View::share('milestoneNavigation', $this->navigationHelper->getMilestoneNavigation());
        View::share('milestoneProgress', $this->navigationHelper->getMilestoneProgress());
        View::share('currentMilestone', $this->milestoneService->getCurrentMilestone());
        View::share('isMilestoneMode', $this->milestoneService->isMilestoneMode());
    }

    /**
     * Determine which milestone a feature becomes available in
     */
    protected function getFeatureAvailableInMilestone(string $routeName): ?int
    {
        $routeMapping = [
            'categories.*' => 2,
            'services.*' => 2,
            'vendors.*' => 2,
            'bookings.*' => 3,
            'payments.*' => 4,
            'notifications.*' => 5,
            'analytics.*' => 6,
            'monitoring.*' => 6
        ];

        foreach ($routeMapping as $pattern => $milestone) {
            if (fnmatch($pattern, $routeName)) {
                return $milestone;
            }
        }

        return null;
    }
}
