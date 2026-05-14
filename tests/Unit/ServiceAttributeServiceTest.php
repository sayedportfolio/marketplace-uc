<?php

namespace Tests\Unit;

use App\Models\EService;
use App\Models\ServiceQuestion;
use App\Services\ServiceAttributeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test ServiceAttributeService
 * Validates Requirements 4.1, 4.9 from Milestone 2
 */
class ServiceAttributeServiceTest extends TestCase
{
    use RefreshDatabase;

    private ServiceAttributeService $service;
    private EService $testService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ServiceAttributeService();
        
        // Create a test service
        $this->testService = EService::factory()->create();
    }

    /**
     * Test listAttributes returns all questions ordered by position
     * Requirement 4.1: Admin can view questions for services
     */
    public function test_list_attributes_returns_ordered_questions()
    {
        // Create questions with different orders
        ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'question' => 'Question 3',
            'order' => 3
        ]);
        ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'question' => 'Question 1',
            'order' => 1
        ]);
        ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'question' => 'Question 2',
            'order' => 2
        ]);

        $attributes = $this->service->listAttributes($this->testService);

        $this->assertCount(3, $attributes);
        $this->assertEquals('Question 1', $attributes[0]->question);
        $this->assertEquals('Question 2', $attributes[1]->question);
        $this->assertEquals('Question 3', $attributes[2]->question);
    }

    /**
     * Test createAttribute creates a new question
     * Requirement 4.1: Admin can add questions to services
     */
    public function test_create_attribute_creates_question()
    {
        $data = [
            'question' => 'What is your property type?',
            'type' => 'select',
            'options' => json_encode(['House', 'Apartment', 'Commercial']),
            'required' => true,
        ];

        $question = $this->service->createAttribute($this->testService, $data);

        $this->assertInstanceOf(ServiceQuestion::class, $question);
        $this->assertEquals('What is your property type?', $question->question);
        $this->assertEquals('select', $question->type);
        $this->assertTrue($question->required);
        $this->assertEquals($this->testService->id, $question->e_service_id);
    }

    /**
     * Test createAttribute assigns next order position automatically
     * Requirement 4.9: Enforce question ordering using integer position field
     */
    public function test_create_attribute_assigns_next_order()
    {
        // Create first question
        ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'order' => 1
        ]);

        $data = [
            'question' => 'New Question',
            'type' => 'text',
            'required' => false,
        ];

        $question = $this->service->createAttribute($this->testService, $data);

        $this->assertEquals(2, $question->order);
    }

    /**
     * Test createAttribute rejects duplicate question text
     * Requirement 3.7: Question text must be unique within service
     */
    public function test_create_attribute_rejects_duplicate_question()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('already exists for this service');

        ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'question' => 'Duplicate Question'
        ]);

        $data = [
            'question' => 'Duplicate Question',
            'type' => 'text',
            'required' => false,
        ];

        $this->service->createAttribute($this->testService, $data);
    }

    /**
     * Test updateAttribute updates question fields
     * Requirement 4.1: Admin can modify questions
     */
    public function test_update_attribute_updates_fields()
    {
        $question = ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'question' => 'Original Question',
            'type' => 'text',
            'required' => false,
        ]);

        $data = [
            'question' => 'Updated Question',
            'type' => 'number',
            'required' => true,
        ];

        $updated = $this->service->updateAttribute($question, $data);

        $this->assertEquals('Updated Question', $updated->question);
        $this->assertEquals('number', $updated->type);
        $this->assertTrue($updated->required);
    }

    /**
     * Test updateAttribute validates uniqueness when changing question text
     * Requirement 3.7: Question text must be unique within service
     */
    public function test_update_attribute_validates_uniqueness()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('already exists for this service');

        ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'question' => 'Existing Question'
        ]);

        $question = ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'question' => 'Original Question'
        ]);

        $data = [
            'question' => 'Existing Question',
        ];

        $this->service->updateAttribute($question, $data);
    }

    /**
     * Test deleteAttribute removes question
     * Requirement 4.1: Admin can remove questions
     */
    public function test_delete_attribute_removes_question()
    {
        $question = ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
        ]);

        $questionId = $question->id;

        $result = $this->service->deleteAttribute($question);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('service_questions', ['id' => $questionId]);
    }

    /**
     * Test reorderAttributes updates question positions
     * Requirement 4.9: Enforce question ordering using integer position field
     */
    public function test_reorder_attributes_updates_positions()
    {
        $question1 = ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'order' => 1
        ]);
        $question2 = ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'order' => 2
        ]);
        $question3 = ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'order' => 3
        ]);

        $positions = [
            $question1->id => 3,
            $question2->id => 1,
            $question3->id => 2,
        ];

        $this->service->reorderAttributes($this->testService, $positions);

        $this->assertEquals(3, $question1->fresh()->order);
        $this->assertEquals(1, $question2->fresh()->order);
        $this->assertEquals(2, $question3->fresh()->order);
    }

    /**
     * Test reorderAttributes ignores questions from other services
     * Requirement 4.9: Enforce question ordering using integer position field
     */
    public function test_reorder_attributes_ignores_other_service_questions()
    {
        $otherService = EService::factory()->create();
        
        $question1 = ServiceQuestion::factory()->create([
            'e_service_id' => $this->testService->id,
            'order' => 1
        ]);
        $otherQuestion = ServiceQuestion::factory()->create([
            'e_service_id' => $otherService->id,
            'order' => 1
        ]);

        $positions = [
            $question1->id => 2,
            $otherQuestion->id => 5, // Should be ignored
        ];

        $this->service->reorderAttributes($this->testService, $positions);

        $this->assertEquals(2, $question1->fresh()->order);
        $this->assertEquals(1, $otherQuestion->fresh()->order); // Unchanged
    }
}
