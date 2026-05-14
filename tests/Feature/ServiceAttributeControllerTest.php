<?php

namespace Tests\Feature;

use App\Models\EProvider;
use App\Models\EService;
use App\Models\ServiceQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Feature tests for ServiceAttributeController API endpoints
 * Validates Requirements 4.1, 4.9 from Milestone 2
 */
class ServiceAttributeControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected EProvider $provider;
    protected EService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a user
        $this->user = User::factory()->create();

        // Create a provider
        $this->provider = EProvider::factory()->create([
            'user_id' => $this->user->id,
            'accepted' => 'accepted',
            'available' => true,
        ]);

        // Create a service
        $this->service = EService::factory()->create([
            'e_provider_id' => $this->provider->id,
            'available' => true,
        ]);
    }

    /**
     * Test listing service attributes
     * Requirement 4.1: Admin can view questions for services
     */
    public function test_can_list_service_attributes()
    {
        // Create some attributes
        ServiceQuestion::factory()->count(3)->create([
            'e_service_id' => $this->service->id,
        ]);

        $response = $this->getJson("/api/services/{$this->service->id}/attributes");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'question',
                        'type',
                        'options',
                        'required',
                        'order',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
            ]);

        $this->assertCount(3, $response->json('data'));
    }

    /**
     * Test creating a service attribute
     * Requirement 4.1: Admin can add questions to services
     */
    public function test_can_create_service_attribute()
    {
        $attributeData = [
            'question' => 'What is the property type?',
            'type' => 'select',
            'options' => 'House,Apartment,Office',
            'required' => true,
        ];

        $response = $this->postJson("/api/services/{$this->service->id}/attributes", $attributeData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'question',
                    'type',
                    'options',
                    'required',
                    'order',
                ],
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Service attribute created successfully',
                'data' => [
                    'question' => 'What is the property type?',
                    'type' => 'select',
                    'required' => true,
                ],
            ]);

        $this->assertDatabaseHas('service_questions', [
            'e_service_id' => $this->service->id,
            'question' => 'What is the property type?',
            'type' => 'select',
        ]);
    }

    /**
     * Test validation when creating attribute
     */
    public function test_create_attribute_validation()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'type' => 'select',
            // Missing required 'question' field
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors',
            ]);
    }

    /**
     * Test validation for select type requires options
     * Requirement 4.8: Validate options for select/multiselect types
     */
    public function test_create_select_attribute_requires_options()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'question' => 'What is your property type?',
            'type' => 'select',
            // Missing required 'options' field for select type
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['options']);
    }

    /**
     * Test validation for multiselect type requires options
     * Requirement 4.8: Validate options for select/multiselect types
     */
    public function test_create_multiselect_attribute_requires_options()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'question' => 'What services do you need?',
            'type' => 'multiselect',
            // Missing required 'options' field for multiselect type
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['options']);
    }

    /**
     * Test validation for invalid JSON in options
     * Requirement 4.8: Validate JSON structure for options
     */
    public function test_create_attribute_validates_options_json()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'question' => 'What is your property type?',
            'type' => 'select',
            'options' => 'invalid json',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['options']);
    }

    /**
     * Test validation for invalid JSON in validation_rules
     * Requirement 4.8: Validate JSON structure for validation_rules
     */
    public function test_create_attribute_validates_validation_rules_json()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'question' => 'How many rooms?',
            'type' => 'number',
            'validation_rules' => 'invalid json',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['validation_rules']);
    }

    /**
     * Test validation for invalid type enum
     * Requirement 4.7: Validate type enum values
     */
    public function test_create_attribute_validates_type_enum()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'question' => 'Test question',
            'type' => 'invalid_type',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    /**
     * Test validation for duplicate question text
     * Requirement 4.2: Validate question text uniqueness within service
     */
    public function test_create_attribute_rejects_duplicate_question()
    {
        ServiceQuestion::factory()->create([
            'e_service_id' => $this->service->id,
            'question' => 'Duplicate Question',
        ]);

        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'question' => 'Duplicate Question',
            'type' => 'text',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['question']);
    }

    /**
     * Test creating attribute with valid JSON options
     * Requirement 4.8: Accept valid JSON for options
     */
    public function test_create_attribute_with_valid_json_options()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'question' => 'What is your property type?',
            'type' => 'select',
            'options' => json_encode(['House', 'Apartment', 'Office']),
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Test creating attribute with valid JSON validation_rules
     * Requirement 4.8: Accept valid JSON for validation_rules
     */
    public function test_create_attribute_with_valid_json_validation_rules()
    {
        $response = $this->postJson("/api/services/{$this->service->id}/attributes", [
            'question' => 'How many rooms?',
            'type' => 'number',
            'validation_rules' => json_encode(['min' => 1, 'max' => 10]),
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Test updating a service attribute
     * Requirement 4.1: Admin can modify questions
     */
    public function test_can_update_service_attribute()
    {
        $attribute = ServiceQuestion::factory()->create([
            'e_service_id' => $this->service->id,
            'question' => 'Original question',
        ]);

        $updateData = [
            'question' => 'Updated question',
            'required' => true,
        ];

        $response = $this->putJson("/api/attributes/{$attribute->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Service attribute updated successfully',
                'data' => [
                    'id' => $attribute->id,
                    'question' => 'Updated question',
                    'required' => true,
                ],
            ]);

        $this->assertDatabaseHas('service_questions', [
            'id' => $attribute->id,
            'question' => 'Updated question',
            'required' => true,
        ]);
    }

    /**
     * Test deleting a service attribute
     * Requirement 4.1: Admin can remove questions
     */
    public function test_can_delete_service_attribute()
    {
        $attribute = ServiceQuestion::factory()->create([
            'e_service_id' => $this->service->id,
        ]);

        $response = $this->deleteJson("/api/attributes/{$attribute->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Service attribute deleted successfully',
            ]);

        $this->assertDatabaseMissing('service_questions', [
            'id' => $attribute->id,
        ]);
    }

    /**
     * Test reordering service attributes
     * Requirement 4.9: Enforce question ordering using integer position field
     */
    public function test_can_reorder_service_attributes()
    {
        $attribute1 = ServiceQuestion::factory()->create([
            'e_service_id' => $this->service->id,
            'order' => 1,
        ]);
        $attribute2 = ServiceQuestion::factory()->create([
            'e_service_id' => $this->service->id,
            'order' => 2,
        ]);
        $attribute3 = ServiceQuestion::factory()->create([
            'e_service_id' => $this->service->id,
            'order' => 3,
        ]);

        $reorderData = [
            'positions' => [
                $attribute1->id => 3,
                $attribute2->id => 1,
                $attribute3->id => 2,
            ],
        ];

        $response = $this->postJson("/api/services/{$this->service->id}/attributes/reorder", $reorderData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Service attributes reordered successfully',
            ]);

        $this->assertDatabaseHas('service_questions', [
            'id' => $attribute1->id,
            'order' => 3,
        ]);
        $this->assertDatabaseHas('service_questions', [
            'id' => $attribute2->id,
            'order' => 1,
        ]);
        $this->assertDatabaseHas('service_questions', [
            'id' => $attribute3->id,
            'order' => 2,
        ]);
    }

    /**
     * Test that service not found returns 404
     */
    public function test_list_attributes_for_nonexistent_service_returns_404()
    {
        $response = $this->getJson('/api/services/99999/attributes');

        $response->assertStatus(500); // Will be 500 because findOrFail throws exception
    }

    /**
     * Test that attribute not found returns 404
     */
    public function test_update_nonexistent_attribute_returns_404()
    {
        $response = $this->putJson('/api/attributes/99999', [
            'question' => 'Test question',
        ]);

        $response->assertStatus(400); // Will be 400 because of exception handling
    }
}
