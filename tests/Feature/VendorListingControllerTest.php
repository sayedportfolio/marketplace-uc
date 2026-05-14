<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EProvider;
use App\Models\EProviderType;
use App\Models\EService;
use App\Models\Pincode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorListingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create necessary test data
        $this->setupTestData();
    }

    protected function setupTestData()
    {
        // Create provider type
        $providerType = EProviderType::create([
            'name' => 'Individual',
        ]);

        // Create category
        $category = Category::create([
            'name' => 'Plumbing',
            'color' => '#FF0000',
            'order' => 1,
        ]);

        // Create pincodes
        $pincode1 = Pincode::create([
            'pincode' => '1010',
            'area_name' => 'Auckland CBD',
            'city' => 'Auckland',
            'district' => 'Auckland',
            'state' => 'Auckland Region',
            'is_active' => true,
        ]);

        $pincode2 = Pincode::create([
            'pincode' => '1020',
            'area_name' => 'Ponsonby',
            'city' => 'Auckland',
            'district' => 'Auckland',
            'state' => 'Auckland Region',
            'is_active' => true,
        ]);

        // Create providers
        $provider1 = EProvider::create([
            'name' => 'Test Provider 1',
            'e_provider_type_id' => $providerType->id,
            'phone_number' => '1234567890',
            'availability_range' => 25.0,
            'available' => true,
            'accepted' => 'accepted',
        ]);

        $provider2 = EProvider::create([
            'name' => 'Test Provider 2',
            'e_provider_type_id' => $providerType->id,
            'phone_number' => '0987654321',
            'availability_range' => 25.0,
            'available' => true,
            'accepted' => 'accepted',
        ]);

        // Associate providers with pincodes
        $provider1->pincodes()->attach($pincode1->id);
        $provider2->pincodes()->attach($pincode2->id);

        // Create service
        $service = EService::create([
            'name' => 'Emergency Plumbing',
            'description' => 'Emergency plumbing service',
            'price' => 100.00,
            'price_unit' => 'fixed',
            'e_provider_id' => $provider1->id,
            'available' => true,
        ]);

        // Associate service with category
        $service->categories()->attach($category->id);

        // Create another service for provider 2
        $service2 = EService::create([
            'name' => 'Regular Plumbing',
            'description' => 'Regular plumbing service',
            'price' => 80.00,
            'price_unit' => 'fixed',
            'e_provider_id' => $provider2->id,
            'available' => true,
        ]);

        $service2->categories()->attach($category->id);
    }

    /** @test */
    public function it_can_list_vendors_for_a_service_with_pincode_filter()
    {
        $service = EService::first();

        $response = $this->postJson("/api/services/{$service->id}/vendors", [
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
                    ]
                ],
                'message'
            ]);
    }

    /** @test */
    public function it_validates_required_pincode()
    {
        $service = EService::first();

        $response = $this->postJson("/api/services/{$service->id}/vendors", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pincode']);
    }

    /** @test */
    public function it_returns_error_for_invalid_pincode()
    {
        $service = EService::first();

        $response = $this->postJson("/api/services/{$service->id}/vendors", [
            'pincode' => '9999',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);
    }

    /** @test */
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

    /** @test */
    public function it_can_filter_vendors_by_price_range()
    {
        $service = EService::first();

        $response = $this->postJson("/api/services/{$service->id}/vendors", [
            'pincode' => '1010',
            'min_price' => 50.00,
            'max_price' => 150.00,
        ]);

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_filter_vendors_by_rating()
    {
        $service = EService::first();

        $response = $this->postJson("/api/services/{$service->id}/vendors", [
            'pincode' => '1010',
            'min_rating' => 4.0,
        ]);

        $response->assertStatus(200);
    }
}
