<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\EProvider;
use App\Models\EService;
use App\Services\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test SearchService
 * Validates Requirements 7.3, 7.4, 7.5, 7.6, 7.7 from Milestone 2
 */
class SearchServiceTest extends TestCase
{
    use RefreshDatabase;

    private SearchService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SearchService();
    }

    /**
     * Test search returns empty collection for empty query
     */
    public function test_search_returns_empty_for_empty_query()
    {
        $results = $this->service->search('');
        $this->assertCount(0, $results);

        $results = $this->service->search('   ');
        $this->assertCount(0, $results);
    }

    /**
     * Test search finds services by name
     * Requirement 7.3: Search service names using case-insensitive contains matching
     */
    public function test_search_finds_services_by_name()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Plumbing']);
        
        $service1 = EService::factory()->create([
            'name' => 'Emergency Plumbing',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service1->categories()->attach($category->id);

        $service2 = EService::factory()->create([
            'name' => 'House Cleaning',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service2->categories()->attach($category->id);

        $results = $this->service->search('plumbing');

        $this->assertCount(1, $results);
        $this->assertEquals('Emergency Plumbing', $results->first()->name);
    }

    /**
     * Test search is case-insensitive
     * Requirement 7.3: Search service names using case-insensitive contains matching
     */
    public function test_search_is_case_insensitive()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Cleaning']);
        
        $service = EService::factory()->create([
            'name' => 'House Cleaning',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = $this->service->search('HOUSE');
        $this->assertCount(1, $results);

        $results = $this->service->search('house');
        $this->assertCount(1, $results);

        $results = $this->service->search('HoUsE');
        $this->assertCount(1, $results);
    }

    /**
     * Test search finds services by description
     * Requirement 7.4: Search service descriptions using case-insensitive contains matching
     */
    public function test_search_finds_services_by_description()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Plumbing']);
        
        $service = EService::factory()->create([
            'name' => 'Drain Service',
            'description' => 'Emergency drain unblocking and repair',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = $this->service->search('emergency');

        $this->assertCount(1, $results);
        $this->assertEquals('Drain Service', $results->first()->name);
    }

    /**
     * Test search finds services by category name
     * Requirement 7.5: Search category names using case-insensitive contains matching
     */
    public function test_search_finds_services_by_category_name()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Electrical Services']);
        
        $service = EService::factory()->create([
            'name' => 'Wiring Installation',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = $this->service->search('electrical');

        $this->assertCount(1, $results);
        $this->assertEquals('Wiring Installation', $results->first()->name);
    }

    /**
     * Test search only returns available services
     */
    public function test_search_only_returns_available_services()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Cleaning']);
        
        $availableService = EService::factory()->create([
            'name' => 'House Cleaning',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $availableService->categories()->attach($category->id);

        $unavailableService = EService::factory()->create([
            'name' => 'Office Cleaning',
            'available' => false,
            'e_provider_id' => $provider->id
        ]);
        $unavailableService->categories()->attach($category->id);

        $results = $this->service->search('cleaning');

        $this->assertCount(1, $results);
        $this->assertEquals('House Cleaning', $results->first()->name);
    }

    /**
     * Test search limits results to 50
     * Requirement 7.7: Return maximum 50 search results
     */
    public function test_search_limits_results_to_50()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Services']);
        
        // Create 60 services
        for ($i = 1; $i <= 60; $i++) {
            $service = EService::factory()->create([
                'name' => "Service $i",
                'available' => true,
                'e_provider_id' => $provider->id
            ]);
            $service->categories()->attach($category->id);
        }

        $results = $this->service->search('service');

        $this->assertCount(50, $results);
    }

    /**
     * Test ranking algorithm - exact match in name scores 100
     * Requirement 7.6: Return search results ordered by relevance (exact match first)
     */
    public function test_ranking_exact_match_in_name_scores_100()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Services']);
        
        $service = EService::factory()->create([
            'name' => 'Plumbing',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = $this->service->search('plumbing');

        $this->assertEquals(100, $results->first()->search_score);
    }

    /**
     * Test ranking algorithm - partial match in name scores 75
     * Requirement 7.6: Return search results ordered by relevance
     */
    public function test_ranking_partial_match_in_name_scores_75()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Services']);
        
        $service = EService::factory()->create([
            'name' => 'Emergency Plumbing Service',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = $this->service->search('plumbing');

        $this->assertEquals(75, $results->first()->search_score);
    }

    /**
     * Test ranking algorithm - exact match in category scores 50
     * Requirement 7.6: Return search results ordered by relevance
     */
    public function test_ranking_exact_match_in_category_scores_50()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Plumbing']);
        
        $service = EService::factory()->create([
            'name' => 'Drain Service',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = $this->service->search('plumbing');

        $this->assertEquals(50, $results->first()->search_score);
    }

    /**
     * Test ranking algorithm - partial match in description scores 25
     * Requirement 7.6: Return search results ordered by relevance
     */
    public function test_ranking_partial_match_in_description_scores_25()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Services']);
        
        $service = EService::factory()->create([
            'name' => 'Drain Service',
            'description' => 'We provide emergency plumbing services',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = $this->service->search('emergency');

        $this->assertEquals(25, $results->first()->search_score);
    }

    /**
     * Test ranking algorithm orders results by score descending
     * Requirement 7.6: Return search results ordered by relevance (exact match first, then partial match)
     */
    public function test_ranking_orders_by_score_descending()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Services']);
        
        // Exact match - should score 100
        $exactMatch = EService::factory()->create([
            'name' => 'Plumbing',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $exactMatch->categories()->attach($category->id);

        // Partial match in name - should score 75
        $partialMatch = EService::factory()->create([
            'name' => 'Emergency Plumbing',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $partialMatch->categories()->attach($category->id);

        // Match in description - should score 25
        $descMatch = EService::factory()->create([
            'name' => 'Drain Service',
            'description' => 'Plumbing repairs',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $descMatch->categories()->attach($category->id);

        $results = $this->service->search('plumbing');

        $this->assertCount(3, $results);
        $this->assertEquals('Plumbing', $results[0]->name);
        $this->assertEquals(100, $results[0]->search_score);
        $this->assertEquals('Emergency Plumbing', $results[1]->name);
        $this->assertEquals(75, $results[1]->search_score);
        $this->assertEquals('Drain Service', $results[2]->name);
        $this->assertEquals(25, $results[2]->search_score);
    }

    /**
     * Test ranking algorithm combines scores correctly
     */
    public function test_ranking_combines_scores()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Plumbing']);
        
        // Service with partial name match (75) + category exact match (50) + description match (25) = 150
        $service = EService::factory()->create([
            'name' => 'Emergency Plumbing Service',
            'description' => 'We provide emergency repairs',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = $this->service->search('plumbing');

        // Should have 75 (partial name) + 50 (exact category) = 125
        $this->assertEquals(125, $results->first()->search_score);
    }

    /**
     * Test getCachedResults returns null when cache is empty
     * Requirement 20.6: Cache search results in Redis for 5 minutes
     */
    public function test_get_cached_results_returns_null_when_empty()
    {
        $result = $this->service->getCachedResults('nonexistent query');
        
        $this->assertNull($result);
    }

    /**
     * Test cacheResults stores results in cache
     * Requirement 20.7: Set cache TTL to 5 minutes
     * Requirement 28.4: Implement Redis caching for frequently accessed data
     */
    public function test_cache_results_stores_in_cache()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Plumbing']);
        
        $service = EService::factory()->create([
            'name' => 'Test Service',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        $results = collect([$service]);
        
        // Cache the results
        $this->service->cacheResults('test query', $results);
        
        // Retrieve from cache
        $cached = $this->service->getCachedResults('test query');
        
        $this->assertNotNull($cached);
        $this->assertCount(1, $cached);
    }

    /**
     * Test search uses cached results on second call
     * Requirement 20.6: Cache search results in Redis for 5 minutes
     */
    public function test_search_uses_cached_results()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Plumbing']);
        
        $service = EService::factory()->create([
            'name' => 'Plumbing Service',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        // First search - should hit database and cache
        $firstResults = $this->service->search('plumbing');
        $this->assertCount(1, $firstResults);

        // Delete the service from database
        $service->delete();

        // Second search - should return cached results (service still appears)
        $secondResults = $this->service->search('plumbing');
        $this->assertCount(1, $secondResults);
    }

    /**
     * Test cache key normalization for consistent caching
     * Requirement 28.4: Implement Redis caching for frequently accessed data
     */
    public function test_cache_key_normalization()
    {
        $provider = EProvider::factory()->create(['accepted' => 1]);
        $category = Category::factory()->create(['name' => 'Plumbing']);
        
        $service = EService::factory()->create([
            'name' => 'Plumbing Service',
            'available' => true,
            'e_provider_id' => $provider->id
        ]);
        $service->categories()->attach($category->id);

        // Search with different case and whitespace
        $results1 = $this->service->search('  PLUMBING  ');
        $results2 = $this->service->search('plumbing');
        $results3 = $this->service->search('  plumbing');

        // All should return the same cached results
        $this->assertCount(1, $results1);
        $this->assertCount(1, $results2);
        $this->assertCount(1, $results3);
    }
}
