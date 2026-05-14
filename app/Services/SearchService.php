<?php
/*
 * File name: SearchService.php
 * Last modified: 2024.02.11
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Services;

use App\Models\EService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Service for handling search functionality with ranking algorithm
 * Implements Requirements 7.3, 7.4, 7.5, 7.6, 7.7 from Milestone 2
 * Implements Requirements 20.6, 20.7, 28.4 for Redis caching
 */
class SearchService
{
    /**
     * Cache TTL in seconds (5 minutes)
     */
    private const CACHE_TTL = 300;
    /**
     * Search services across multiple fields with ranking
     * 
     * Requirements:
     * - 7.3: Search service names using case-insensitive contains matching
     * - 7.4: Search service descriptions using case-insensitive contains matching
     * - 7.5: Search category names using case-insensitive contains matching
     * - 7.6: Return search results ordered by relevance
     * - 7.7: Return maximum 50 search results
     * 
     * @param string $query Search query string
     * @return Collection
     */
    public function search(string $query): Collection
    {
        if (empty(trim($query))) {
            return new Collection();
        }

        // Check cache first
        $cached = $this->getCachedResults($query);
        if ($cached !== null) {
            Log::info('Search cache hit', ['query' => $query]);
            return $cached;
        }

        // Search database across multiple fields
        $results = EService::query()
            ->where('available', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%")
                  ->orWhere('description', 'LIKE', "%{$query}%")
                  ->orWhereHas('categories', function ($q) use ($query) {
                      $q->where('name', 'LIKE', "%{$query}%");
                  });
            })
            ->with(['categories', 'eProvider'])
            ->get();

        // Rank results by relevance
        $ranked = $this->rankResults($results, $query);

        // Limit to 50 results
        $limited = $ranked->take(50);

        // Cache results for 5 minutes
        $this->cacheResults($query, $limited);

        Log::info('Search performed', [
            'query' => $query,
            'total_results' => $results->count(),
            'returned_results' => $limited->count(),
        ]);

        return $limited;
    }

    /**
     * Rank search results by relevance score
     * 
     * Scoring algorithm:
     * - Exact match in service name: 100 points
     * - Partial match in service name: 75 points
     * - Exact match in category name: 50 points
     * - Partial match in description: 25 points
     * 
     * Requirements:
     * - 7.6: Return search results ordered by relevance (exact match first, then partial match)
     * 
     * @param Collection $results
     * @param string $query
     * @return Collection
     */
    public function rankResults(Collection $results, string $query): Collection
    {
        $lowerQuery = strtolower(trim($query));

        return $results->map(function ($service) use ($lowerQuery) {
            $score = 0;
            $lowerName = strtolower($service->name);
            $lowerDesc = strtolower($service->description ?? '');

            // Exact match in service name: 100 points
            if ($lowerName === $lowerQuery) {
                $score += 100;
            }
            // Partial match in service name: 75 points
            elseif (str_contains($lowerName, $lowerQuery)) {
                $score += 75;
            }

            // Check category names for exact match: 50 points
            foreach ($service->categories as $category) {
                $lowerCategory = strtolower($category->name);
                if ($lowerCategory === $lowerQuery) {
                    $score += 50;
                    break; // Only count once
                }
            }

            // Partial match in description: 25 points
            if (str_contains($lowerDesc, $lowerQuery)) {
                $score += 25;
            }

            // Attach score to service for sorting
            $service->search_score = $score;
            return $service;
        })
        ->sortByDesc('search_score')
        ->values();
    }

    /**
     * Get cached search results from Redis
     * 
     * Requirements:
     * - 20.6: Cache search results in Redis for 5 minutes
     * - 28.4: Implement Redis caching for frequently accessed data
     * 
     * @param string $query Search query string
     * @return Collection|null Returns cached results or null if not found
     */
    public function getCachedResults(string $query): ?Collection
    {
        $cacheKey = $this->getCacheKey($query);
        
        $cached = Cache::get($cacheKey);
        
        return $cached ? collect($cached) : null;
    }

    /**
     * Cache search results in Redis
     * 
     * Requirements:
     * - 20.7: Set cache TTL to 5 minutes
     * - 28.4: Implement Redis caching for frequently accessed data
     * 
     * @param string $query Search query string
     * @param Collection $results Search results to cache
     * @return void
     */
    public function cacheResults(string $query, Collection $results): void
    {
        $cacheKey = $this->getCacheKey($query);
        
        // Cache for 5 minutes (300 seconds)
        Cache::put($cacheKey, $results->toArray(), self::CACHE_TTL);
        
        Log::debug('Search results cached', [
            'query' => $query,
            'cache_key' => $cacheKey,
            'ttl' => self::CACHE_TTL,
            'result_count' => $results->count(),
        ]);
    }

    /**
     * Generate cache key based on search query
     * 
     * @param string $query Search query string
     * @return string Cache key
     */
    private function getCacheKey(string $query): string
    {
        // Normalize query: trim and lowercase for consistent caching
        $normalizedQuery = strtolower(trim($query));
        
        // Create cache key with prefix
        return 'search:' . md5($normalizedQuery);
    }
}
