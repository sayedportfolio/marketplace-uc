<?php
/*
 * File name: VendorRegistrationTest.php
 * Last modified: 2026.02.25 at 10:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EProvider;
use App\Models\Pincode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class VendorRegistrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test categories
        Category::factory()->count(5)->create();
        
        // Create test pincodes
        Pincode::factory()->count(10)->create();
    }

    /**
     * Test vendor registration with individual business type.
     * Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.8, 12.9
     */
    public function test_vendor_registration_with_individual_business_type()
    {
        $categories = Category::take(3)->pluck('id')->toArray();
        
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'phone_number' => '0211234567',
            'business_type' => 'individual',
            'ird_number' => '123-456-789',
            'bank_account' => '12-3456-7890123-00',
            'categories' => $categories,
        ];

        $response = $this->postJson('/api/provider/register', $data);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'user',
                    'provider_id',
                    'verification_status',
                ],
                'message',
            ]);

        // Verify user was created
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'phone_number' => '0211234567',
        ]);

        // Verify provider was created with correct fields
        $this->assertDatabaseHas('e_providers', [
            'name' => 'John Doe',
            'business_type' => 'individual',
            'ird_number' => '123-456-789',
            'bank_account' => '12-3456-7890123-00',
            'verification_status' => 'pending',
        ]);

        // Verify categories were associated
        $provider = EProvider::where('name', 'John Doe')->first();
        $this->assertCount(3, $provider->categories);
    }

    /**
     * Test vendor registration with business business type.
     * Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.8, 12.9
     */
    public function test_vendor_registration_with_business_business_type()
    {
        $categories = Category::take(2)->pluck('id')->toArray();
        
        $data = [
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'phone_number' => '0221234567',
            'business_type' => 'business',
            'trading_name' => 'Smith Services Ltd',
            'gst_number' => '123-456-789',
            'business_bank_account' => '12-3456-7890123-00',
            'categories' => $categories,
        ];

        $response = $this->postJson('/api/provider/register', $data);

        $response->assertStatus(200);

        // Verify provider was created with correct fields
        $this->assertDatabaseHas('e_providers', [
            'name' => 'Jane Smith',
            'business_type' => 'business',
            'trading_name' => 'Smith Services Ltd',
            'gst_number' => '123-456-789',
            'business_bank_account' => '12-3456-7890123-00',
            'verification_status' => 'pending',
        ]);
    }

    /**
     * Test vendor registration validation - minimum 1 category.
     * Requirements: 12.6, 13.4
     */
    public function test_vendor_registration_requires_minimum_one_category()
    {
        $data = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'phone_number' => '0231234567',
            'business_type' => 'individual',
            'ird_number' => '123-456-789',
            'bank_account' => '12-3456-7890123-00',
            'categories' => [], // Empty categories
        ];

        $response = $this->postJson('/api/provider/register', $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test vendor registration validation - maximum 10 categories.
     * Requirements: 12.7, 13.5
     */
    public function test_vendor_registration_limits_maximum_ten_categories()
    {
        // Create 11 categories
        $categories = Category::factory()->count(11)->create()->pluck('id')->toArray();
        
        $data = [
            'name' => 'Test User',
            'email' => 'test2@example.com',
            'password' => 'password123',
            'phone_number' => '0241234567',
            'business_type' => 'individual',
            'ird_number' => '123-456-789',
            'bank_account' => '12-3456-7890123-00',
            'categories' => $categories,
        ];

        $response = $this->postJson('/api/provider/register', $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test vendor registration prevents duplicate email.
     * Requirements: 12.10
     */
    public function test_vendor_registration_prevents_duplicate_email()
    {
        // Create existing user
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $categories = Category::take(2)->pluck('id')->toArray();
        
        $data = [
            'name' => 'Test User',
            'email' => 'existing@example.com', // Duplicate email
            'password' => 'password123',
            'phone_number' => '0251234567',
            'business_type' => 'individual',
            'ird_number' => '123-456-789',
            'bank_account' => '12-3456-7890123-00',
            'categories' => $categories,
        ];

        $response = $this->postJson('/api/provider/register', $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test vendor registration prevents duplicate phone number.
     * Requirements: 12.10
     */
    public function test_vendor_registration_prevents_duplicate_phone_number()
    {
        // Create existing user
        User::factory()->create([
            'phone_number' => '0261234567',
        ]);

        $categories = Category::take(2)->pluck('id')->toArray();
        
        $data = [
            'name' => 'Test User',
            'email' => 'test3@example.com',
            'password' => 'password123',
            'phone_number' => '0261234567', // Duplicate phone
            'business_type' => 'individual',
            'ird_number' => '123-456-789',
            'bank_account' => '12-3456-7890123-00',
            'categories' => $categories,
        ];

        $response = $this->postJson('/api/provider/register', $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test service pincode selection endpoint.
     * Requirements: 15.4, 15.5, 15.6
     */
    public function test_vendor_can_update_service_pincodes()
    {
        // Create user and provider
        $user = User::factory()->create();
        $provider = EProvider::factory()->create();
        $provider->users()->attach($user->id);

        // Get test pincodes
        $pincodes = Pincode::take(5)->pluck('id')->toArray();

        // Authenticate as user
        $this->actingAs($user, 'api');

        $response = $this->putJson('/api/vendor/service-pincodes', [
            'pincodes' => $pincodes,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'provider_id',
                    'pincodes',
                ],
                'message',
            ]);

        // Verify pincodes were associated
        $this->assertCount(5, $provider->fresh()->pincodes);
    }

    /**
     * Test service pincode selection requires minimum 1 pincode.
     * Requirements: 15.4
     */
    public function test_vendor_pincode_selection_requires_minimum_one()
    {
        $user = User::factory()->create();
        $provider = EProvider::factory()->create();
        $provider->users()->attach($user->id);

        $this->actingAs($user, 'api');

        $response = $this->putJson('/api/vendor/service-pincodes', [
            'pincodes' => [], // Empty
        ]);

        $response->assertStatus(422);
    }

    /**
     * Test service pincode selection limits maximum 50 pincodes.
     * Requirements: 15.5
     */
    public function test_vendor_pincode_selection_limits_maximum_fifty()
    {
        $user = User::factory()->create();
        $provider = EProvider::factory()->create();
        $provider->users()->attach($user->id);

        // Create 51 pincodes
        $pincodes = Pincode::factory()->count(51)->create()->pluck('id')->toArray();

        $this->actingAs($user, 'api');

        $response = $this->putJson('/api/vendor/service-pincodes', [
            'pincodes' => $pincodes,
        ]);

        $response->assertStatus(422);
    }
}
