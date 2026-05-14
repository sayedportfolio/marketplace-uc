<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\MilestoneService;

class MilestoneApiMiddleware
{
    protected $milestoneService;

    public function __construct(MilestoneService $milestoneService)
    {
        $this->milestoneService = $milestoneService;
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

        $endpoint = $request->getPathInfo();

        // Check if API endpoint is enabled in current milestone
        if (!$this->milestoneService->isApiEndpointEnabled($endpoint)) {
            return response()->json([
                'error' => 'API endpoint not available in current milestone',
                'endpoint' => $endpoint,
                'current_milestone' => $this->milestoneService->getCurrentMilestone()['name'],
                'milestone_number' => $this->milestoneService->getCurrentMilestone()
            ], 404);
        }

        return $next($request);
    }
}
