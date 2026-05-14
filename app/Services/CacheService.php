<?php
/*
 * File name: CacheService.php
 * Last modified: 2024.02.25
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Service for managing Redis caching infrastructure
 * Implements Requirements 28.4, 28.5, 28.6 from Milestone 2
 */
class CacheService
{
    /**
     * Cache TTL constants (in seconds)
     */
    public const CATEGORY_LIST_TTL = 3600; // 1 hour
    public const SERVICE_LIST_TTL = 1800;  // 30 minutes
    public const SEARCH_RESULTS_TTL = 300; // 5 minutes

    /**
     * Cache key prefixes
     */
    private const CATEGORY_LIST_KEY = 'categories:list';
    private const SERVICE_LIST_KEY = 'services:list:category:';
    private const SEARCH_KEY = 'search:';

    /**
     * Get cached data or execute callback and cache result
     * 
     * @param string $key Cache key
     * @param int $ttl Time to live in seconds
     * @param callable $callback Function to execute if cache miss
     * @return mixed
     */
    public function remember(string $key, int $ttl, callable $callback)
    {
        try {
            return Cache::remember($key, $ttl, $callback);
        } catch (\Exception $e) {
            Log::error('Cache remember failed', [
                'key' => $key,
                'error' => $e->getMessage()
            ]);
            // Fallback to direct execution if cache fails
            return $callback();
        }
    }

    /**
     * Invalidate cache by key
     * 
     * @param string $key Cache key
     * @return bool
     */
    public function forget(string $key): bool
    {
        try {
            return Cache::forget($key);
        } catch (\Exception $e) {
            Log::error('Cache forget failed', [
                'key' => $key,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Invalidate cache by pattern
     * 
     * @param string $pattern Cache key pattern (e.g., 'services:list:*')
     * @return void
     */
    public function forgetByPattern(string $pattern): void
    {
        try {
            // Check if Redis is being used
            $driver = config('cache.default');
            
            if ($driver === 'redis') {
                $redis = Cache::getRedis();
                $keys = $redis->keys($pattern);
                
                if (!empty($keys)) {
                    foreach ($keys as $key) {
                        Cache::forget($key);
                    }
                    Log::info('Cache invalidated by pattern', [
                        'pattern' => $pattern,
                        'keys_deleted' => count($keys)
                    ]);
                }
            } else {
                // For file-based or other cache drivers, just flush all cache
                // since pattern matching isn't supported
                Cache::flush();
                Log::info('Cache flushed (pattern matching not supported for file driver)', [
                    'pattern' => $pattern,
                    'driver' => $driver
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Cache pattern forget failed', [
                'pattern' => $pattern,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get category list cache key
     * 
     * @return string
     */
    public function getCategoryListKey(): string
    {
        return self::CATEGORY_LIST_KEY;
    }

    /**
     * Get service list cache key for a category
     * 
     * @param int $categoryId
     * @return string
     */
    public function getServiceListKey(int $categoryId): string
    {
        return self::SERVICE_LIST_KEY . $categoryId;
    }

    /**
     * Get search cache key
     * 
     * @param string $query
     * @return string
     */
    public function getSearchKey(string $query): string
    {
        $normalizedQuery = strtolower(trim($query));
        return self::SEARCH_KEY . md5($normalizedQuery);
    }

    /**
     * Invalidate all category caches
     * 
     * @return void
     */
    public function invalidateCategoryCache(): void
    {
        $this->forget(self::CATEGORY_LIST_KEY);
        Log::info('Category cache invalidated');
    }

    /**
     * Invalidate service caches for a category
     * 
     * @param int $categoryId
     * @return void
     */
    public function invalidateServiceCache(int $categoryId): void
    {
        $key = $this->getServiceListKey($categoryId);
        $this->forget($key);
        Log::info('Service cache invalidated', ['category_id' => $categoryId]);
    }

    /**
     * Invalidate all service caches
     * 
     * @return void
     */
    public function invalidateAllServiceCaches(): void
    {
        $this->forgetByPattern(self::SERVICE_LIST_KEY . '*');
        Log::info('All service caches invalidated');
    }

    /**
     * Invalidate search caches
     * 
     * @return void
     */
    public function invalidateSearchCache(): void
    {
        $this->forgetByPattern(self::SEARCH_KEY . '*');
        Log::info('Search cache invalidated');
    }

    /**
     * Clear all application caches
     * 
     * @return void
     */
    public function clearAll(): void
    {
        try {
            Cache::flush();
            Log::info('All caches cleared');
        } catch (\Exception $e) {
            Log::error('Cache clear all failed', [
                'error' => $e->getMessage()
            ]);
        }
    }
}
