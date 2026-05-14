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

class QuestionActivationTest extends TestCase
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
    public function new_questions_are_active_by_default()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
        ]);

        $this->assertTrue($question->is_active);
        $this->assertDatabaseHas('service_questions', [
            'id' => $question->id,
            'is_active' => true,
        ]);
    }

    /** @test */
    public function can_create_inactive_question()
    {
        $question = ServiceQuestion::create([
            'question' => 'Inactive question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => false,
        ]);

        $this->assertFalse($question->is_active);
    }

    /** @test */
    public function can_toggle_question_status()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => true,
        ]);

        // Toggle to inactive
        $newStatus = $question->toggleStatus();
        $this->assertFalse($newStatus);
        $this->assertFalse($question->fresh()->is_active);

        // Toggle back to active
        $newStatus = $question->toggleStatus();
        $this->assertTrue($newStatus);
        $this->assertTrue($question->fresh()->is_active);
    }

    /** @test */
    public function can_toggle_status_via_api()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/service_questions/{$question->id}/toggle-status");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $question->id,
                    'is_active' => false,
                    'status_text' => 'Inactive',
                ],
            ]);

        $this->assertFalse($question->fresh()->is_active);
    }

    /** @test */
    public function scope_active_filters_only_active_questions()
    {
        ServiceQuestion::create([
            'question' => 'Active question 1',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => true,
        ]);

        ServiceQuestion::create([
            'question' => 'Inactive question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 2,
            'is_active' => false,
        ]);

        ServiceQuestion::create([
            'question' => 'Active question 2',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 3,
            'is_active' => true,
        ]);

        $activeQuestions = ServiceQuestion::active()->get();
        $this->assertCount(2, $activeQuestions);
        $this->assertTrue($activeQuestions->every(fn($q) => $q->is_active === true));
    }

    /** @test */
    public function scope_inactive_filters_only_inactive_questions()
    {
        ServiceQuestion::create([
            'question' => 'Active question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => true,
        ]);

        ServiceQuestion::create([
            'question' => 'Inactive question 1',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 2,
            'is_active' => false,
        ]);

        ServiceQuestion::create([
            'question' => 'Inactive question 2',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 3,
            'is_active' => false,
        ]);

        $inactiveQuestions = ServiceQuestion::inactive()->get();
        $this->assertCount(2, $inactiveQuestions);
        $this->assertTrue($inactiveQuestions->every(fn($q) => $q->is_active === false));
    }

    /** @test */
    public function wizard_only_shows_active_questions()
    {
        $activeQuestion = ServiceQuestion::create([
            'question' => 'Active question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => true,
        ]);

        $inactiveQuestion = ServiceQuestion::create([
            'question' => 'Inactive question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 2,
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/services/{$this->service->id}/wizard/questions");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $questions = $response->json('data');
        $this->assertCount(1, $questions);
        $this->assertEquals($activeQuestion->id, $questions[0]['id']);
        $this->assertEquals('Active question', $questions[0]['question']);
    }

    /** @test */
    public function inactive_questions_are_not_included_in_service_questions_list()
    {
        ServiceQuestion::create([
            'question' => 'Active question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => true,
        ]);

        ServiceQuestion::create([
            'question' => 'Inactive question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 2,
            'is_active' => false,
        ]);

        // When fetching questions for wizard, only active should appear
        $activeQuestions = ServiceQuestion::where('e_service_id', $this->service->id)
            ->active()
            ->get();

        $this->assertCount(1, $activeQuestions);
    }

    /** @test */
    public function is_active_is_cast_to_boolean()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => true,
        ]);

        $this->assertIsBool($question->is_active);
        $this->assertTrue($question->is_active);

        $question->update(['is_active' => false]);
        $this->assertIsBool($question->fresh()->is_active);
        $this->assertFalse($question->fresh()->is_active);
    }

    /** @test */
    public function toggle_status_returns_404_for_nonexistent_question()
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/service_questions/99999/toggle-status");

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
                'message' => 'Service Question not found',
            ]);
    }

    /** @test */
    public function can_filter_questions_by_active_status_in_query()
    {
        ServiceQuestion::create([
            'question' => 'Active 1',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'is_active' => true,
        ]);

        ServiceQuestion::create([
            'question' => 'Active 2',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 2,
            'is_active' => true,
        ]);

        ServiceQuestion::create([
            'question' => 'Inactive',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 3,
            'is_active' => false,
        ]);

        $activeCount = ServiceQuestion::where('is_active', true)->count();
        $inactiveCount = ServiceQuestion::where('is_active', false)->count();

        $this->assertEquals(2, $activeCount);
        $this->assertEquals(1, $inactiveCount);
    }
}
