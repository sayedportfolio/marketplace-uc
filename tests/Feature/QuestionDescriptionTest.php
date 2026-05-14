<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EProvider;
use App\Models\EService;
use App\Models\ServiceQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class QuestionDescriptionTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $admin;
    protected EService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin user
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        // Create category
        $category = Category::factory()->create();

        // Create provider
        $provider = EProvider::factory()->create();

        // Create service
        $this->service = EService::factory()->create([
            'e_provider_id' => $provider->id,
        ]);
        $this->service->categories()->attach($category->id);
    }

    /** @test */
    public function can_create_question_with_description_and_placeholder()
    {
        $questionData = [
            'question' => 'What is your preferred time?',
            'description' => 'Please select a time slot that works best for you. We will confirm availability.',
            'placeholder_text' => 'Select time slot',
            'type' => 'select',
            'options' => json_encode(['Morning', 'Afternoon', 'Evening']),
            'required' => true,
            'e_service_id' => $this->service->id,
            'order' => 1,
        ];

        $question = ServiceQuestion::create($questionData);

        $this->assertDatabaseHas('service_questions', [
            'id' => $question->id,
            'question' => 'What is your preferred time?',
            'description' => 'Please select a time slot that works best for you. We will confirm availability.',
            'placeholder_text' => 'Select time slot',
        ]);
    }

    /** @test */
    public function can_create_question_without_description()
    {
        $questionData = [
            'question' => 'How many people?',
            'type' => 'number',
            'required' => true,
            'e_service_id' => $this->service->id,
            'order' => 1,
        ];

        $question = ServiceQuestion::create($questionData);

        $this->assertDatabaseHas('service_questions', [
            'id' => $question->id,
            'question' => 'How many people?',
            'description' => null,
            'placeholder_text' => null,
        ]);
    }

    /** @test */
    public function description_cannot_exceed_1000_characters()
    {
        $longDescription = str_repeat('a', 1001);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $validator = \Validator::make([
            'question' => 'Test question',
            'description' => $longDescription,
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
        ], ServiceQuestion::$rules);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }
    }

    /** @test */
    public function placeholder_text_cannot_exceed_100_characters()
    {
        $longPlaceholder = str_repeat('a', 101);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $validator = \Validator::make([
            'question' => 'Test question',
            'placeholder_text' => $longPlaceholder,
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
        ], ServiceQuestion::$rules);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }
    }

    /** @test */
    public function description_is_cast_to_string()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'description' => 'This is a description',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
        ]);

        $this->assertIsString($question->description);
        $this->assertEquals('This is a description', $question->description);
    }

    /** @test */
    public function placeholder_text_is_cast_to_string()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'placeholder_text' => 'Enter value here',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
        ]);

        $this->assertIsString($question->placeholder_text);
        $this->assertEquals('Enter value here', $question->placeholder_text);
    }

    /** @test */
    public function can_update_question_description()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'description' => 'Original description',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
        ]);

        $question->update([
            'description' => 'Updated description',
        ]);

        $this->assertEquals('Updated description', $question->fresh()->description);
    }

    /** @test */
    public function can_retrieve_question_with_description_via_api()
    {
        $question = ServiceQuestion::create([
            'question' => 'What is your budget?',
            'description' => 'Please provide your estimated budget for this service.',
            'placeholder_text' => 'e.g., $500',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/service-questions/{$question->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'question' => 'What is your budget?',
                    'description' => 'Please provide your estimated budget for this service.',
                    'placeholder_text' => 'e.g., $500',
                ],
            ]);
    }

    /** @test */
    public function description_supports_multiline_text()
    {
        $multilineDescription = "Line 1: Important information\nLine 2: Additional details\nLine 3: More context";

        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'description' => $multilineDescription,
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
        ]);

        $this->assertEquals($multilineDescription, $question->description);
        $this->assertStringContainsString("\n", $question->description);
    }
}
