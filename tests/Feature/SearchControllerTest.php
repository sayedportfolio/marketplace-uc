<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EProvider;
use App\Models\EService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Feature tests for SearchController API endpoints
 * Validates Requirements 7.1, 7.9 from Milestone 2
 */
class SearchControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected EProvider $provider;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
        $this->user = User::factory()->create();
        $this->provider = EProvider::factory()->create([
            'user_id' => $this->user->id,
            'accepted' => 'accepted',
            'available' => true,
        ]);
        $this->category = Category::factory()->create(['name' => 'Plumbing']);
    }

    /**
     * Test search endpoint requires query parameter
     * Requirement 7.1: Provide search API endpoint accepting query parameter
     */
    public function test_search_requires_query_parameter()
    {
        $response = $this->getJson('/api/search');

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['q'],
            ]);
    }

    /**
     * Test search endpoint validates query parameter
     */
    public function test_search_validates_query_parameter()
    {
        // Empty query
        $response = $this->getJson('/api/search?q=');
        $response->assertStatus(422);

        // Query too long
        $longQuery = str_repeat('a', 256);
        $response = $this->getJson('/api/search?q=' . $longQuery);
        $response->assertStatus(422);
    }

    /**
     * Test search returns results with correct structure
     * Requirement 7.9: Return service name, category, thumbnail in search results
     */
    public function test_search_returns_correct_structure()
    {
        $service = EService::factory()->create([
            'name' => 'Emergency Plumbing',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=plumbing');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'query',
                'count',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'description',
                        'price',
                        'price_unit',
                        'category' => [
                            'id',
                            'name',
                        ],
                        'thumbnail',
                        'provider' => [
                            'id',
                            'name',
                        ],
                        'search_score',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'query' => 'plumbing',
            ]);
    }

    /**
     * Test search finds services by name
     */
    public function test_search_finds_services_by_name()
    {
        $service = EService::factory()->create([
            'name' => 'Emergency Plumbing Service',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=plumbing');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1,
            ])
            ->assertJsonFragment([
                'name' => 'Emergency Plumbing Service',
            ]);
    }

    /**
     * Test search finds services by category
     */
    public function test_search_finds_services_by_category()
    {
        $service = EService::factory()->create([
            'name' => 'Drain Repair',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=plumbing');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1,
            ])
            ->assertJsonFragment([
                'name' => 'Drain Repair',
            ]);
    }

    /**
     * Test search finds services by description
     */
    public function test_search_finds_services_by_description()
    {
        $service = EService::factory()->create([
            'name' => 'Drain Service',
            'description' => 'Emergency plumbing repairs and maintenance',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=emergency');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1,
            ])
            ->assertJsonFragment([
                'name' => 'Drain Service',
            ]);
    }

    /**
     * Test search is case-insensitive
     */
    public function test_search_is_case_insensitive()
    {
        $service = EService::factory()->create([
            'name' => 'House Cleaning',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=HOUSE');
        $response->assertStatus(200)->assertJson(['count' => 1]);

        $response = $this->getJson('/api/search?q=house');
        $response->assertStatus(200)->assertJson(['count' => 1]);

        $response = $this->getJson('/api/search?q=HoUsE');
        $response->assertStatus(200)->assertJson(['count' => 1]);
    }

    /**
     * Test search only returns available services
     */
    public function test_search_only_returns_available_services()
    {
        $availableService = EService::factory()->create([
            'name' => 'House Cleaning',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $availableService->categories()->attach($this->category->id);

        $unavailableService = EService::factory()->create([
            'name' => 'Office Cleaning',
            'available' => false,
            'e_provider_id' => $this->provider->id,
        ]);
        $unavailableService->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=cleaning');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1,
            ])
            ->assertJsonFragment([
                'name' => 'House Cleaning',
            ])
            ->assertJsonMissing([
                'name' => 'Office Cleaning',
            ]);
    }

    /**
     * Test search returns empty results for no matches
     */
    public function test_search_returns_empty_for_no_matches()
    {
        $response = $this->getJson('/api/search?q=nonexistent');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'query' => 'nonexistent',
                'count' => 0,
                'data' => [],
            ]);
    }

    /**
     * Test search limits results to 50
     */
    public function test_search_limits_results_to_50()
    {
        // Create 60 services
        for ($i = 1; $i <= 60; $i++) {
            $service = EService::factory()->create([
                'name' => "Service $i",
                'available' => true,
                'e_provider_id' => $this->provider->id,
            ]);
            $service->categories()->attach($this->category->id);
        }

        $response = $this->getJson('/api/search?q=service');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 50,
            ]);
    }

    /**
     * Test search returns results ordered by relevance
     */
    public function test_search_returns_results_ordered_by_relevance()
    {
        // Exact match - should score 100
        $exactMatch = EService::factory()->create([
            'name' => 'Plumbing',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $exactMatch->categories()->attach($this->category->id);

        // Partial match - should score 75
        $partialMatch = EService::factory()->create([
            'name' => 'Emergency Plumbing',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $partialMatch->categories()->attach($this->category->id);

        // Description match - should score 25
        $descMatch = EService::factory()->create([
            'name' => 'Drain Service',
            'description' => 'Plumbing repairs',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $descMatch->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=plumbing');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 3,
            ]);

        $data = $response->json('data');
        
        // Verify order by search_score
        $this->assertEquals('Plumbing', $data[0]['name']);
        $this->assertEquals(100, $data[0]['search_score']);
        
        $this->assertEquals('Emergency Plumbing', $data[1]['name']);
        $this->assertEquals(75, $data[1]['search_score']);
        
        $this->assertEquals('Drain Service', $data[2]['name']);
        $this->assertEquals(25, $data[2]['search_score']);
    }

    /**
     * Test search includes category information
     * Requirement 7.9: Return category in search results
     */
    public function test_search_includes_category_information()
    {
        $service = EService::factory()->create([
            'name' => 'Plumbing Service',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=plumbing');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'category' => [
                    'id' => $this->category->id,
                    'name' => 'Plumbing',
                ],
            ]);
    }

    /**
     * Test search includes provider information
     */
    public function test_search_includes_provider_information()
    {
        $service = EService::factory()->create([
            'name' => 'Plumbing Service',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=plumbing');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'provider' => [
                    'id' => $this->provider->id,
                    'name' => $this->provider->name,
                ],
            ]);
    }
}
