<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EProvider;
use App\Models\EService;
use App\Models\ServiceQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Milestone 2 Week 2 Checkpoint Test
 * Task 11: Ensure service management and search work end-to-end
 * 
 * Verifies:
 * 1. Admin can create, edit, and delete services
 * 2. Image uploads and optimization work correctly
 * 3. Service attributes can be configured
 * 4. Search API returns relevant results
 * 5. Search results are cached properly
 */
class Milestone02Week2CheckpointTest extends TestCase
{
    use WithFaker;

    protected User $adminUser;
    protected EProvider $provider;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        // Create admin user
        $this->adminUser = User::factory()->create([
            'email' => 'admin@test.com',
        ]);

        // Create provider
        $this->provider = EProvider::factory()->create([
            'user_id' => $this->adminUser->id,
            'accepted' => 'accepted',
            'available' => true,
        ]);

        // Create category
        $this->category = Category::factory()->create([
            'name' => 'Plumbing Services',
        ]);
    }

    /**
     * CHECKPOINT 1: Verify admin can create services
     * Task 11 requirement: Admin can create, edit, and delete services
     */
    public function test_checkpoint_1_admin_can_create_service()
    {
        $serviceData = [
            'name' => 'Emergency Drain Unblocking',
            'description' => 'Fast and reliable drain unblocking service',
            'price' => 50.00,
            'price_unit' => 'Fixed',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ];

        $response = $this->postJson("/api/categories/{$this->category->id}/services", $serviceData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'description',
                    'price',
                    'available',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Emergency Drain Unblocking',
                    'price' => 50.00,
                ],
            ]);

        $this->assertDatabaseHas('e_services', [
            'name' => 'Emergency Drain Unblocking',
            'price' => 50.00,
        ]);
    }

    /**
     * CHECKPOINT 2: Verify admin can edit services
     * Task 11 requirement: Admin can create, edit, and delete services
     */
    public function test_checkpoint_2_admin_can_edit_service()
    {
        $service = EService::factory()->create([
            'name' => 'Original Service Name',
            'price' => 50.00,
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $updateData = [
            'name' => 'Updated Service Name',
            'price' => 75.00,
            'description' => 'Updated description',
        ];

        $response = $this->putJson("/api/services/{$service->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Updated Service Name',
                    'price' => 75.00,
                ],
            ]);

        $this->assertDatabaseHas('e_services', [
            'id' => $service->id,
            'name' => 'Updated Service Name',
            'price' => 75.00,
        ]);
    }

    /**
     * CHECKPOINT 3: Verify admin can delete services
     * Task 11 requirement: Admin can create, edit, and delete services
     */
    public function test_checkpoint_3_admin_can_delete_service()
    {
        $service = EService::factory()->create([
            'name' => 'Service to Delete',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $response = $this->deleteJson("/api/services/{$service->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Service deleted successfully',
            ]);

        $this->assertDatabaseMissing('e_services', [
            'id' => $service->id,
        ]);
    }

    /**
     * CHECKPOINT 4: Verify image uploads work correctly
     * Task 11 requirement: Image uploads and optimization work correctly
     */
    public function test_checkpoint_4_image_uploads_work()
    {
        $service = EService::factory()->create([
            'name' => 'Service with Images',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $image1 = UploadedFile::fake()->image('service1.jpg', 1920, 1080);
        $image2 = UploadedFile::fake()->image('service2.png', 1920, 1080);

        $response = $this->postJson("/api/services/{$service->id}/images", [
            'images' => [$image1, $image2],
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'images' => [
                        '*' => [
                            'id',
                            'url',
                            'thumbnail',
                        ],
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
            ]);

        // Verify images were stored
        $this->assertCount(2, $response->json('data.images'));
    }

    /**
     * CHECKPOINT 5: Verify image validation works
     * Task 11 requirement: Image uploads and optimization work correctly
     */
    public function test_checkpoint_5_image_validation_works()
    {
        $service = EService::factory()->create([
            'name' => 'Service for Validation Test',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        // Test invalid file type
        $invalidFile = UploadedFile::fake()->create('document.pdf', 1000);

        $response = $this->postJson("/api/services/{$service->id}/images", [
            'images' => [$invalidFile],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['images.0']);

        // Test file too large (over 5MB)
        $largeFile = UploadedFile::fake()->image('large.jpg')->size(6000);

        $response = $this->postJson("/api/services/{$service->id}/images", [
            'images' => [$largeFile],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['images.0']);
    }

    /**
     * CHECKPOINT 6: Verify service attributes can be configured
     * Task 11 requirement: Service attributes can be configured
     */
    public function test_checkpoint_6_service_attributes_can_be_configured()
    {
        $service = EService::factory()->create([
            'name' => 'Service with Attributes',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        // Create a text attribute
        $textAttribute = [
            'question' => 'What is your property type?',
            'type' => 'text',
            'required' => true,
        ];

        $response = $this->postJson("/api/services/{$service->id}/attributes", $textAttribute);
        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'question' => 'What is your property type?',
                    'type' => 'text',
                    'required' => true,
                ],
            ]);

        // Create a select attribute with options
        $selectAttribute = [
            'question' => 'How many rooms need service?',
            'type' => 'select',
            'options' => json_encode(['1-2 rooms', '3-4 rooms', '5+ rooms']),
            'required' => true,
        ];

        $response = $this->postJson("/api/services/{$service->id}/attributes", $selectAttribute);
        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'question' => 'How many rooms need service?',
                    'type' => 'select',
                ],
            ]);

        // Verify attributes were created
        $this->assertDatabaseHas('service_questions', [
            'e_service_id' => $service->id,
            'question' => 'What is your property type?',
        ]);

        $this->assertDatabaseHas('service_questions', [
            'e_service_id' => $service->id,
            'question' => 'How many rooms need service?',
        ]);
    }

    /**
     * CHECKPOINT 7: Verify service attributes can be reordered
     * Task 11 requirement: Service attributes can be configured
     */
    public function test_checkpoint_7_service_attributes_can_be_reordered()
    {
        $service = EService::factory()->create([
            'name' => 'Service for Reordering',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        $attr1 = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'order' => 1,
        ]);
        $attr2 = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'order' => 2,
        ]);
        $attr3 = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'order' => 3,
        ]);

        $reorderData = [
            'positions' => [
                $attr1->id => 3,
                $attr2->id => 1,
                $attr3->id => 2,
            ],
        ];

        $response = $this->postJson("/api/services/{$service->id}/attributes/reorder", $reorderData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Service attributes reordered successfully',
            ]);

        $this->assertDatabaseHas('service_questions', [
            'id' => $attr1->id,
            'order' => 3,
        ]);
        $this->assertDatabaseHas('service_questions', [
            'id' => $attr2->id,
            'order' => 1,
        ]);
    }

    /**
     * CHECKPOINT 8: Verify search API returns relevant results
     * Task 11 requirement: Search API returns relevant results
     */
    public function test_checkpoint_8_search_returns_relevant_results()
    {
        // Create services with different relevance scores
        $exactMatch = EService::factory()->create([
            'name' => 'Plumbing',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $exactMatch->categories()->attach($this->category->id);

        $partialMatch = EService::factory()->create([
            'name' => 'Emergency Plumbing Service',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $partialMatch->categories()->attach($this->category->id);

        $descriptionMatch = EService::factory()->create([
            'name' => 'Drain Repair',
            'description' => 'Professional plumbing repairs',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $descriptionMatch->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=plumbing');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'query' => 'plumbing',
                'count' => 3,
            ])
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'category',
                        'thumbnail',
                        'search_score',
                    ],
                ],
            ]);

        $data = $response->json('data');

        // Verify results are ordered by relevance
        $this->assertEquals('Plumbing', $data[0]['name']);
        $this->assertEquals(100, $data[0]['search_score']);

        $this->assertEquals('Emergency Plumbing Service', $data[1]['name']);
        $this->assertEquals(75, $data[1]['search_score']);

        $this->assertEquals('Drain Repair', $data[2]['name']);
        $this->assertEquals(25, $data[2]['search_score']);
    }

    /**
     * CHECKPOINT 9: Verify search is case-insensitive
     * Task 11 requirement: Search API returns relevant results
     */
    public function test_checkpoint_9_search_is_case_insensitive()
    {
        $service = EService::factory()->create([
            'name' => 'House Cleaning Service',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        // Test different case variations
        $response1 = $this->getJson('/api/search?q=HOUSE');
        $response1->assertStatus(200)->assertJson(['count' => 1]);

        $response2 = $this->getJson('/api/search?q=house');
        $response2->assertStatus(200)->assertJson(['count' => 1]);

        $response3 = $this->getJson('/api/search?q=HoUsE');
        $response3->assertStatus(200)->assertJson(['count' => 1]);
    }

    /**
     * CHECKPOINT 10: Verify search results are cached properly
     * Task 11 requirement: Search results are cached properly
     */
    public function test_checkpoint_10_search_results_are_cached()
    {
        $service = EService::factory()->create([
            'name' => 'Cached Service',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $service->categories()->attach($this->category->id);

        // Clear cache before test
        Cache::flush();

        // First search - should hit database and cache
        $response1 = $this->getJson('/api/search?q=cached');
        $response1->assertStatus(200)->assertJson(['count' => 1]);

        // Delete the service from database
        $service->delete();

        // Second search - should return cached results (service still appears)
        $response2 = $this->getJson('/api/search?q=cached');
        $response2->assertStatus(200)->assertJson(['count' => 1]);

        // Verify the service name is still in cached results
        $data = $response2->json('data');
        $this->assertEquals('Cached Service', $data[0]['name']);
    }

    /**
     * CHECKPOINT 11: Verify search only returns available services
     * Task 11 requirement: Search API returns relevant results
     */
    public function test_checkpoint_11_search_only_returns_available_services()
    {
        $availableService = EService::factory()->create([
            'name' => 'Available Service',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ]);
        $availableService->categories()->attach($this->category->id);

        $unavailableService = EService::factory()->create([
            'name' => 'Unavailable Service',
            'available' => false,
            'e_provider_id' => $this->provider->id,
        ]);
        $unavailableService->categories()->attach($this->category->id);

        $response = $this->getJson('/api/search?q=service');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1,
            ])
            ->assertJsonFragment([
                'name' => 'Available Service',
            ])
            ->assertJsonMissing([
                'name' => 'Unavailable Service',
            ]);
    }

    /**
     * CHECKPOINT 12: Verify search limits results to 50
     * Task 11 requirement: Search API returns relevant results
     */
    public function test_checkpoint_12_search_limits_results_to_50()
    {
        // Create 60 services
        for ($i = 1; $i <= 60; $i++) {
            $service = EService::factory()->create([
                'name' => "Test Service $i",
                'available' => true,
                'e_provider_id' => $this->provider->id,
            ]);
            $service->categories()->attach($this->category->id);
        }

        $response = $this->getJson('/api/search?q=test');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 50,
            ]);
    }

    /**
     * CHECKPOINT 13: Verify complete end-to-end workflow
     * Task 11 requirement: All features work together
     */
    public function test_checkpoint_13_complete_end_to_end_workflow()
    {
        // Step 1: Create a service
        $serviceData = [
            'name' => 'Complete Workflow Service',
            'description' => 'Testing complete workflow',
            'price' => 100.00,
            'price_unit' => 'Fixed',
            'available' => true,
            'e_provider_id' => $this->provider->id,
        ];

        $createResponse = $this->postJson("/api/categories/{$this->category->id}/services", $serviceData);
        $createResponse->assertStatus(201);
        $serviceId = $createResponse->json('data.id');

        // Step 2: Add service attributes
        $attributeData = [
            'question' => 'What is the urgency level?',
            'type' => 'select',
            'options' => json_encode(['Normal', 'Urgent', 'Emergency']),
            'required' => true,
        ];

        $attrResponse = $this->postJson("/api/services/{$serviceId}/attributes", $attributeData);
        $attrResponse->assertStatus(201);

        // Step 3: Upload images
        $image = UploadedFile::fake()->image('workflow.jpg', 1920, 1080);
        $imageResponse = $this->postJson("/api/services/{$serviceId}/images", [
            'images' => [$image],
        ]);
        $imageResponse->assertStatus(200);

        // Step 4: Search for the service
        $searchResponse = $this->getJson('/api/search?q=workflow');
        $searchResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1,
            ])
            ->assertJsonFragment([
                'name' => 'Complete Workflow Service',
            ]);

        // Step 5: Update the service
        $updateData = [
            'name' => 'Updated Workflow Service',
            'price' => 150.00,
        ];
        $updateResponse = $this->putJson("/api/services/{$serviceId}", $updateData);
        $updateResponse->assertStatus(200);

        // Step 6: Verify updated service appears in search
        Cache::flush(); // Clear cache to get fresh results
        $searchResponse2 = $this->getJson('/api/search?q=updated');
        $searchResponse2->assertStatus(200)
            ->assertJson(['count' => 1])
            ->assertJsonFragment([
                'name' => 'Updated Workflow Service',
            ]);

        // Step 7: Delete the service
        $deleteResponse = $this->deleteJson("/api/services/{$serviceId}");
        $deleteResponse->assertStatus(200);

        // Step 8: Verify service no longer appears in search
        Cache::flush(); // Clear cache
        $searchResponse3 = $this->getJson('/api/search?q=workflow');
        $searchResponse3->assertStatus(200)->assertJson(['count' => 0]);
    }
}
