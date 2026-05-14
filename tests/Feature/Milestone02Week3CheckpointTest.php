<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EProvider;
use App\Models\EProviderType;
use App\Models\EService;
use App\Models\EServiceReview;
use App\Models\Pincode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Milestone 02 Week 3 Checkpoint Test
 * 
 * Task 14: Checkpoint - Ensure vendor listing and filtering work end-to-end
 * 
 * This test verifies:
 * 1. Pincode-based vendor matching works correctly
 * 2. Price range filtering works
 * 3. Rating filtering works
 * 4. Combined filters work correctly
 * 5. API returns correct vendor list
 */
class Milestone02Week3CheckpointTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $providerType;
    protected $category;
    protected $service;
    protected $pincode1;
    protected $pincode2;
    protected $provider1;
    protected $provider2;
    protected $provider3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setupTestData();
    }

    protected function setupTestData()
    {
        // Create provider type
        $this->providerType = EProviderType::create([
            'name' => 'Individual',
        ]);

        // Create category
        $this->category = Category::create([
            'name' => 'Plumbing',
            'color' => '#FF0000',
            'order' => 1,
        ]);

        // Create pincodes
        $this->pincode1 = Pincode::create([
            'pincode' => '1010',
            'area_name' => 'Auckland CBD',
            'city' => 'Auckland',
            'district' => 'Auckland',
            'state' => 'Auckland Region',
            'is_active' => true,
        ]);

        $this->pincode2 = Pincode::create([
            'pincode' => '1020',
            'area_name' => 'Ponsonby',
            'city' => 'Auckland',
            'district' => 'Auckland',
            'state' => 'Auckland Region',
            'is_active' => true,
        ]);

        // Create providers with different characteristics
        // Provider 1: Serves pincode 1010, high price, high rating
        $this->provider1 = EProvider::create([
            'name' => 'Premium Plumber',
            'e_provider_type_id' => $this->providerType->id,
            'phone_number' => '1234567890',
            'availability_range' => 25.0,
            'available' => true,
            'accepted' => 'accepted',
        ]);
        $this->provider1->pincodes()->attach($this->pincode1->id);

        // Provider 2: Serves pincode 1010, medium price, medium rating
        $this->provider2 = EProvider::create([
            'name' => 'Standard Plumber',
            'e_provider_type_id' => $this->providerType->id,
            'phone_number' => '2345678901',
            'availability_range' => 25.0,
            'available' => true,
            'accepted' => 'accepted',
        ]);
        $this->provider2->pincodes()->attach($this->pincode1->id);

        // Provider 3: Serves pincode 1020, low price, low rating
        $this->provider3 = EProvider::create([
            'name' => 'Budget Plumber',
            'e_provider_type_id' => $this->providerType->id,
            'phone_number' => '3456789012',
            'availability_range' => 25.0,
            'available' => true,
            'accepted' => 'accepted',
        ]);
        $this->provider3->pincodes()->attach($this->pincode2->id);

        // Create services with different prices
        $service1 = EService::create([
            'name' => 'Premium Emergency Plumbing',
            'description' => 'High-end emergency plumbing service',
            'price' => 200.00,
            'discount_price' => 180.00,
            'price_unit' => 'fixed',
            'e_provider_id' => $this->provider1->id,
            'available' => true,
        ]);
        $service1->categories()->attach($this->category->id);

        $service2 = EService::create([
            'name' => 'Standard Plumbing',
            'description' => 'Standard plumbing service',
            'price' => 100.00,
            'discount_price' => 90.00,
            'price_unit' => 'fixed',
            'e_provider_id' => $this->provider2->id,
            'available' => true,
        ]);
        $service2->categories()->attach($this->category->id);

        $service3 = EService::create([
            'name' => 'Budget Plumbing',
            'description' => 'Affordable plumbing service',
            'price' => 50.00,
            'discount_price' => 45.00,
            'price_unit' => 'fixed',
            'e_provider_id' => $this->provider3->id,
            'available' => true,
        ]);
        $service3->categories()->attach($this->category->id);

        // Use the first service for testing
        $this->service = $service1;

        // Create a test user for reviews
        $user = User::create([
            'name' => 'Test User',
            'email' => 'testuser@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create reviews to set ratings
        // Provider 1: 4.5 rating (high) - reviews on service1
        EServiceReview::create([
            'review' => 'Excellent service',
            'rate' => 5,
            'user_id' => $user->id,
            'e_service_id' => $service1->id,
        ]);
        EServiceReview::create([
            'review' => 'Very good',
            'rate' => 4,
            'user_id' => $user->id,
            'e_service_id' => $service1->id,
        ]);

        // Provider 2: 3.5 rating (medium) - reviews on service2
        EServiceReview::create([
            'review' => 'Good service',
            'rate' => 4,
            'user_id' => $user->id,
            'e_service_id' => $service2->id,
        ]);
        EServiceReview::create([
            'review' => 'Average',
            'rate' => 3,
            'user_id' => $user->id,
            'e_service_id' => $service2->id,
        ]);

        // Provider 3: 2.5 rating (low) - reviews on service3
        EServiceReview::create([
            'review' => 'Below average',
            'rate' => 3,
            'user_id' => $user->id,
            'e_service_id' => $service3->id,
        ]);
        EServiceReview::create([
            'review' => 'Not great',
            'rate' => 2,
            'user_id' => $user->id,
            'e_service_id' => $service3->id,
        ]);
    }

    /**
     * Test 1: Verify pincode-based vendor matching works correctly
     * 
     * @test
     */
    public function it_filters_vendors_by_pincode_correctly()
    {
        // Request vendors for pincode 1010
        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '1010',
        ]);

        $response->assertStatus(200);
        $data = $response->json('data');

        // Should return 2 providers (provider1 and provider2)
        $this->assertCount(2, $data);

        // Verify the correct providers are returned
        $providerNames = collect($data)->pluck('name')->toArray();
        $this->assertContains('Premium Plumber', $providerNames);
        $this->assertContains('Standard Plumber', $providerNames);
        $this->assertNotContains('Budget Plumber', $providerNames);
    }

    /**
     * Test 2: Verify price range filtering works
     * 
     * @test
     */
    public function it_filters_vendors_by_price_range_correctly()
    {
        // Request vendors with price range 80-120
        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '1010',
            'min_price' => 80.00,
            'max_price' => 120.00,
        ]);

        $response->assertStatus(200);
        $data = $response->json('data');

        // Should return only provider2 (price 90-100)
        $this->assertGreaterThanOrEqual(1, count($data));

        // Verify provider2 is in the results
        $providerNames = collect($data)->pluck('name')->toArray();
        $this->assertContains('Standard Plumber', $providerNames);
    }

    /**
     * Test 3: Verify rating filtering works
     * 
     * @test
     */
    public function it_filters_vendors_by_rating_correctly()
    {
        // Request vendors with minimum rating 4.0
        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '1010',
            'min_rating' => 4.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json('data');

        // Should return only provider1 (rating 4.5)
        $this->assertGreaterThanOrEqual(1, count($data));

        // Verify all returned providers have rating >= 4.0
        foreach ($data as $vendor) {
            $this->assertGreaterThanOrEqual(4.0, $vendor['rating']);
        }
    }

    /**
     * Test 4: Verify combined filters work correctly
     * 
     * @test
     */
    public function it_applies_combined_filters_correctly()
    {
        // Request vendors with pincode, price range, and rating filters
        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '1010',
            'min_price' => 50.00,
            'max_price' => 200.00,
            'min_rating' => 3.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json('data');

        // Should return providers that match all criteria
        $this->assertGreaterThanOrEqual(1, count($data));

        // Verify all returned providers meet the criteria
        foreach ($data as $vendor) {
            $this->assertGreaterThanOrEqual(3.0, $vendor['rating']);
        }

        // Verify provider3 is NOT in results (wrong pincode)
        $providerNames = collect($data)->pluck('name')->toArray();
        $this->assertNotContains('Budget Plumber', $providerNames);
    }

    /**
     * Test 5: Verify API returns correct vendor list structure
     * 
     * @test
     */
    public function it_returns_correct_vendor_list_structure()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '1010',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'rating',
                        'total_reviews',
                        'phone_number',
                        'availability_range',
                        'available',
                        'profile_photo_url',
                        'e_provider_type',
                    ]
                ],
                'message'
            ]);

        // Verify data types
        $data = $response->json('data');
        if (count($data) > 0) {
            $vendor = $data[0];
            $this->assertIsInt($vendor['id']);
            $this->assertIsString($vendor['name']);
            $this->assertIsNumeric($vendor['rating']);
            $this->assertIsInt($vendor['total_reviews']);
            $this->assertIsBool($vendor['available']);
        }
    }

    /**
     * Test 6: Verify vendors are sorted by rating descending
     * 
     * @test
     */
    public function it_sorts_vendors_by_rating_descending()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '1010',
        ]);

        $response->assertStatus(200);
        $data = $response->json('data');

        // Verify vendors are sorted by rating (highest first)
        if (count($data) > 1) {
            $ratings = collect($data)->pluck('rating')->toArray();
            $sortedRatings = collect($ratings)->sortDesc()->values()->toArray();
            $this->assertEquals($sortedRatings, $ratings);
        }
    }

    /**
     * Test 7: Verify only verified vendors are returned
     * 
     * @test
     */
    public function it_returns_only_verified_vendors()
    {
        // Create an unverified provider
        $unverifiedProvider = EProvider::create([
            'name' => 'Unverified Plumber',
            'e_provider_type_id' => $this->providerType->id,
            'phone_number' => '9999999999',
            'availability_range' => 25.0,
            'available' => true,
            'accepted' => 'pending', // Not verified
        ]);
        $unverifiedProvider->pincodes()->attach($this->pincode1->id);

        $service = EService::create([
            'name' => 'Unverified Service',
            'description' => 'Service from unverified provider',
            'price' => 75.00,
            'price_unit' => 'fixed',
            'e_provider_id' => $unverifiedProvider->id,
            'available' => true,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '1010',
        ]);

        $response->assertStatus(200);
        $data = $response->json('data');

        // Verify unverified provider is NOT in results
        $providerNames = collect($data)->pluck('name')->toArray();
        $this->assertNotContains('Unverified Plumber', $providerNames);
    }

    /**
     * Test 8: Verify only available vendors are returned
     * 
     * @test
     */
    public function it_returns_only_available_vendors()
    {
        // Create an unavailable provider
        $unavailableProvider = EProvider::create([
            'name' => 'Unavailable Plumber',
            'e_provider_type_id' => $this->providerType->id,
            'phone_number' => '8888888888',
            'availability_range' => 25.0,
            'available' => false, // Not available
            'accepted' => 'accepted',
        ]);
        $unavailableProvider->pincodes()->attach($this->pincode1->id);

        $service = EService::create([
            'name' => 'Unavailable Service',
            'description' => 'Service from unavailable provider',
            'price' => 85.00,
            'price_unit' => 'fixed',
            'e_provider_id' => $unavailableProvider->id,
            'available' => true,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '1010',
        ]);

        $response->assertStatus(200);
        $data = $response->json('data');

        // Verify unavailable provider is NOT in results
        $providerNames = collect($data)->pluck('name')->toArray();
        $this->assertNotContains('Unavailable Plumber', $providerNames);
    }

    /**
     * Test 9: Verify error handling for invalid pincode
     * 
     * @test
     */
    public function it_returns_error_for_invalid_pincode()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/vendors", [
            'pincode' => '9999',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test 10: Verify error handling for non-existent service
     * 
     * @test
     */
    public function it_returns_error_for_non_existent_service()
    {
        $response = $this->postJson("/api/services/99999/vendors", [
            'pincode' => '1010',
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
            ]);
    }
}
