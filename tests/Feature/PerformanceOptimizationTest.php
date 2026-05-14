<?php
/*
 * File name: PerformanceOptimizationTest.php
 * Last modified: 2024.02.25
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EService;
use App\Models\EProvider;
use App\Models\Pincode;
use App\Services\CacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Test performance optimizations
 * 
 * Verifies:
 * - Requirement 28.1: Category list responds within 500ms
 * - Requirement 28.2: Search responds within 500ms
 * - Requirement 28.3: Vendor listing responds within 1 second
 * - Requirement 28.4: Redis caching infrastructure
 * - Requirement 28.5: Category list caching (1 hour)
 * - Requirement 28.6: Service list caching (30 minutes)
 * - Requirement 28.8: Vendor listing pagination (20 per page)
 * - Requirement 20.9: Log slow queries exceeding 1 second
 * - Requirement 28.10: Monitor API response times
 */
class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Clear cache before each test
        Cache::flush();
    }

    /**
     * Test category list responds within 500ms
     * Requirement 28.1
     */
    public function test_category_list_responds_within_500ms()
    {
        // Create test categories
        Category::factory()->count(10)->create();

        $startTime = microtime(true);
        
        $response = $this->getJson('/api/categories');
        
        $endTime = microtime(true);
        $responseTime = ($endTime - $startTime) * 1000; // Convert to milliseconds

        $response->assertStatus(200);
        $this->assertLessThan(500, $responseTime, "Category list response time ({$responseTime}ms) exceeds 500ms");
    }

    /**
     * Test category list is cached for 1 hour
     * Requirement 28.5
     */
    public function test_category_list_is_cached()
    {
        // Create test categories
        Category::factory()->count(5)->create();

        // First request - should cache
        $response1 = $this->getJson('/api/categories');
        $response1->assertStatus(200);

        // Verify cache exists
        $cacheService = app(CacheService::class);
        $cacheKey = $cacheService->getCategoryListKey() . ':' . md5(json_encode([]));
        
        $this->assertTrue(Cache::has($cacheKey), 'Category list should be cached');

        // Second request - should use cache (faster)
        $startTime = microtime(true);
        $response2 = $this->getJson('/api/categories');
        $endTime = microtime(true);
        $cachedResponseTime = ($endTime - $startTime) * 1000;

        $response2->assertStatus(200);
        
        // Cached response should be very fast (< 100ms)
        $this->assertLessThan(100, $cachedResponseTime, "Cached response should be faster");
    }

    /**
     * Test category cache is invalidated on update
     * Requirement 28.5
     */
    public function test_category_cache_invalidated_on_update()
    {
        $category = Category::factory()->create(['name' => 'Original Name']);

        // Cache the category list
        $this->getJson('/api/categories');
        
        $cacheService = app(CacheService::class);
        $cacheKey = $cacheService->getCategoryListKey() . ':' . md5(json_encode([]));
        $this->assertTrue(Cache::has($cacheKey));

        // Update category (should invalidate cache)
        $categoryService = app(\App\Services\CategoryService::class);
        $categoryService->updateCategory($category, ['name' => 'Updated Name']);

        // Cache should be cleared
        $this->assertFalse(Cache::has($cacheKey), 'Category cache should be invalidated after update');
    }

    /**
     * Test search responds within 500ms
     * Requirement 28.2
     */
    public function test_search_responds_within_500ms()
    {
        // Create test data
        $category = Category::factory()->create();
        EService::factory()->count(20)->create([
            'available' => true,
        ]);

        $startTime = microtime(true);
        
        $response = $this->getJson('/api/search?query=service');
        
        $endTime = microtime(true);
        $responseTime = ($endTime - $startTime) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(500, $responseTime, "Search response time ({$responseTime}ms) exceeds 500ms");
    }

    /**
     * Test search results are cached for 5 minutes
     * Requirement 20.7
     */
    public function test_search_results_are_cached()
    {
        // Create test data
        $category = Category::factory()->create();
        EService::factory()->count(10)->create([
            'available' => true,
        ]);

        // First search - should cache
        $response1 = $this->getJson('/api/search?query=service');
        $response1->assertStatus(200);

        // Second search - should use cache (faster)
        $startTime = microtime(true);
        $response2 = $this->getJson('/api/search?query=service');
        $endTime = microtime(true);
        $cachedResponseTime = ($endTime - $startTime) * 1000;

        $response2->assertStatus(200);
        
        // Cached response should be very fast (< 100ms)
        $this->assertLessThan(100, $cachedResponseTime, "Cached search response should be faster");
    }

    /**
     * Test vendor listing responds within 1 second
     * Requirement 28.3
     */
    public function test_vendor_listing_responds_within_1_second()
    {
        // Create test data
        $category = Category::factory()->create();
        $service = EService::factory()->create([
            'available' => true,
        ]);
        
        $pincode = Pincode::factory()->create([
            'pincode' => '1010',
            'is_active' => true,
        ]);

        // Create vendors
        $vendors = EProvider::factory()->count(25)->create([
            'accepted' => 'accepted',
            'available' => true,
        ]);

        // Associate vendors with category and pincode
        foreach ($vendors as $vendor) {
            $vendor->categories()->attach($category->id);
            $vendor->pincodes()->attach($pincode->id);
        }

        $startTime = microtime(true);
        
        $response = $this->postJson("/api/services/{$service->id}/vendors", [
            'pincode' => '1010',
        ]);
        
        $endTime = microtime(true);
        $responseTime = ($endTime - $startTime) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(1000, $responseTime, "Vendor listing response time ({$responseTime}ms) exceeds 1 second");
    }

    /**
     * Test vendor listing pagination (20 per page)
     * Requirement 28.8
     */
    public function test_vendor_listing_pagination()
    {
        // Create test data
        $category = Category::factory()->create();
        $service = EService::factory()->create([
            'available' => true,
        ]);
        
        $pincode = Pincode::factory()->create([
            'pincode' => '1010',
            'is_active' => true,
        ]);

        // Create 25 vendors
        $vendors = EProvider::factory()->count(25)->create([
            'accepted' => 'accepted',
            'available' => true,
        ]);

        foreach ($vendors as $vendor) {
            $vendor->categories()->attach($category->id);
            $vendor->pincodes()->attach($pincode->id);
        }

        // Test first page
        $response = $this->postJson("/api/services/{$service->id}/vendors", [
            'pincode' => '1010',
            'page' => 1,
            'per_page' => 20,
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        // Verify pagination structure
        $this->assertArrayHasKey('data', $data['data']);
        $this->assertArrayHasKey('meta', $data['data']);
        $this->assertArrayHasKey('links', $data['data']);

        // Verify page 1 has 20 vendors
        $this->assertCount(20, $data['data']['data']);

        // Verify meta information
        $this->assertEquals(1, $data['data']['meta']['current_page']);
        $this->assertEquals(20, $data['data']['meta']['per_page']);
        $this->assertEquals(25, $data['data']['meta']['total']);
        $this->assertEquals(2, $data['data']['meta']['total_pages']);

        // Test second page
        $response2 = $this->postJson("/api/services/{$service->id}/vendors", [
            'pincode' => '1010',
            'page' => 2,
            'per_page' => 20,
        ]);

        $response2->assertStatus(200);
        $data2 = $response2->json();

        // Verify page 2 has 5 vendors (25 total - 20 on page 1)
        $this->assertCount(5, $data2['data']['data']);
        $this->assertEquals(2, $data2['data']['meta']['current_page']);
    }

    /**
     * Test API response time monitoring header
     * Requirement 28.10
     */
    public function test_api_response_time_header_is_present()
    {
        Category::factory()->count(5)->create();

        $response = $this->getJson('/api/categories');

        $response->assertStatus(200);
        $this->assertTrue($response->headers->has('X-Response-Time'), 'Response should include X-Response-Time header');
        
        $responseTime = $response->headers->get('X-Response-Time');
        $this->assertStringContainsString('ms', $responseTime, 'Response time should be in milliseconds');
    }

    /**
     * Test Redis caching infrastructure is working
     * Requirement 28.4
     */
    public function test_redis_caching_infrastructure()
    {
        // Test cache set and get
        $testKey = 'test:cache:key';
        $testValue = ['data' => 'test value'];

        Cache::put($testKey, $testValue, 60);
        
        $this->assertTrue(Cache::has($testKey), 'Cache should store values');
        $this->assertEquals($testValue, Cache::get($testKey), 'Cache should retrieve correct values');

        Cache::forget($testKey);
        $this->assertFalse(Cache::has($testKey), 'Cache should delete values');
    }

    /**
     * Test service list caching
     * Requirement 28.6
     */
    public function test_service_list_is_cached()
    {
        // Create test services
        $category = Category::factory()->create();
        EService::factory()->count(10)->create([
            'available' => true,
        ]);

        // First request - should cache
        $response1 = $this->getJson('/api/e_services');
        $response1->assertStatus(200);

        // Second request - should use cache (faster)
        $startTime = microtime(true);
        $response2 = $this->getJson('/api/e_services');
        $endTime = microtime(true);
        $cachedResponseTime = ($endTime - $startTime) * 1000;

        $response2->assertStatus(200);
        
        // Cached response should be very fast (< 100ms)
        $this->assertLessThan(100, $cachedResponseTime, "Cached service list response should be faster");
    }
}
