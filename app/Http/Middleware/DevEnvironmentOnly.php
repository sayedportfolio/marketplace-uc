<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Middleware to restrict access to development environment only
 * 
 * Task: EXT-5 - Delete Button (Dev Environment Only)
 * Prevents dangerous operations in production
 */
class DevEnvironmentOnly
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Only allow in local or development environment
        if (!app()->environment(['local', 'development', 'testing'])) {
            return response()->json([
                'success' => false,
                'message' => 'This endpoint is only available in development environment',
            ], 403);
        }

        return $next($request);
    }
}
