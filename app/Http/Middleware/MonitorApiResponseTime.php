<?php
/*
 * File name: MonitorApiResponseTime.php
 * Last modified: 2024.02.25
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Middleware for monitoring API response times
 * Implements Requirements 20.9, 28.10 from Milestone 2
 */
class MonitorApiResponseTime
{
    /**
     * Slow query threshold in milliseconds
     */
    private const SLOW_QUERY_THRESHOLD = 1000; // 1 second

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Record start time
        $startTime = microtime(true);

        // Process the request
        $response = $next($request);

        // Calculate response time in milliseconds
        $endTime = microtime(true);
        $responseTime = ($endTime - $startTime) * 1000;

        // Add response time header
        $response->headers->set('X-Response-Time', round($responseTime, 2) . 'ms');

        // Log slow queries
        if ($responseTime > self::SLOW_QUERY_THRESHOLD) {
            Log::warning('Slow API response detected', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'response_time_ms' => round($responseTime, 2),
                'threshold_ms' => self::SLOW_QUERY_THRESHOLD,
                'user_id' => auth()->id(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        // Log all API requests with response time
        Log::info('API request completed', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'response_time_ms' => round($responseTime, 2),
            'status_code' => $response->status(),
            'user_id' => auth()->id(),
        ]);

        return $response;
    }
}
