<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\MilestoneService;
use Symfony\Component\HttpFoundation\Response;

class MilestoneApiFilter
{
    protected $milestoneService;

    public function __construct(MilestoneService $milestoneService)
    {
        $this->milestoneService = $milestoneService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip filtering if milestone mode is disabled
        if (!$this->milestoneService->isMilestoneMode()) {
            return $next($request);
        }

        $endpoint = $request->getPathInfo();

        // Check if the API endpoint is enabled for current milestone
        if (!$this->milestoneService->isApiEndpointEnabled($endpoint)) {
            return response()->json([
                'error' => 'Feature not available',
                'message' => 'This feature is not available in the current milestone.',
                'milestone' => $this->milestoneService->getCurrentMilestone()['name'],
                'available_in' => $this->getFeatureAvailabilityInfo($endpoint)
            ], 404);
        }

        return $next($request);
    }

    /**
     * Get information about when the feature will be available
     */
    protected function getFeatureAvailabilityInfo(string $endpoint): ?string
    {
        $milestones = $this->milestoneService->getAllMilestones();
        
        foreach ($milestones as $number => $milestone) {
            $patterns = config("milestones.api_patterns.{$number}.enabled", []);
            
            foreach ($patterns as $pattern) {
                if ($this->matchesPattern($endpoint, $pattern)) {
                    return "Milestone {$number}: {$milestone['name']}";
                }
            }
        }

        return null;
    }

    /**
     * Match endpoint against pattern
     */
    protected function matchesPattern(string $endpoint, string $pattern): bool
    {
        if ($pattern === '*') {
            return true;
        }

        $regex = str_replace(['*', '/'], ['.*', '\/'], $pattern);
        $regex = '/^' . $regex . '$/';

        return preg_match($regex, $endpoint);
    }
}
