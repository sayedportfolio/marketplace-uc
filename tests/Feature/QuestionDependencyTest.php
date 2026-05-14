<?php

namespace Tests\Feature;

use App\Models\EService;
use App\Models\ServiceQuestion;
use App\Services\QuestionDependencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test suite for question dependency logic
 * 
 * Task: EXT-9 - Question Dependency Logic
 * Tests conditional question display based on dependencies
 */
class QuestionDependencyTest extends TestCase
{
    use RefreshDatabase;

    protected QuestionDependencyService $dependencyService;
    protected EService $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->dependencyService = app(QuestionDependencyService::class);
        
        // Create a test service
        $this->service = EService::factory()->create([
            'name' => 'Test Service',
        ]);
    }

    /** @test */
    public function question_can_have_dependency()
    {
        $parentQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Do you need installation?',
            'type' => 'select',
            'options' => json_encode(['Yes', 'No']),
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $childQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'What type of installation?',
            'type' => 'select',
            'options' => json_encode(['Wall mount', 'Floor stand']),
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $parentQuestion->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'equals',
        ]);

        $this->assertTrue($childQuestion->hasDependency());
        $this->assertEquals($parentQuestion->id, $childQuestion->depends_on_question_id);
    }

    /** @test */
    public function dependency_evaluates_equals_logic_correctly()
    {
        $parentQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Property type?',
            'type' => 'select',
            'options' => json_encode(['House', 'Apartment']),
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $childQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Number of floors?',
            'type' => 'number',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $parentQuestion->id,
            'depends_on_answer' => ['House'],
            'dependency_logic' => 'equals',
        ]);

        // Should show when answer is 'House'
        $this->assertTrue($childQuestion->evaluateDependency('House'));
        
        // Should not show when answer is 'Apartment'
        $this->assertFalse($childQuestion->evaluateDependency('Apartment'));
    }

    /** @test */
    public function dependency_evaluates_not_equals_logic_correctly()
    {
        $parentQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Have existing system?',
            'type' => 'select',
            'options' => json_encode(['Yes', 'No']),
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $childQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Preferred brand?',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $parentQuestion->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'not_equals',
        ]);

        // Should show when answer is NOT 'Yes'
        $this->assertTrue($childQuestion->evaluateDependency('No'));
        
        // Should not show when answer is 'Yes'
        $this->assertFalse($childQuestion->evaluateDependency('Yes'));
    }

    /** @test */
    public function dependency_evaluates_contains_logic_correctly()
    {
        $parentQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Select services needed',
            'type' => 'multiselect',
            'options' => json_encode(['Cleaning', 'Repair', 'Installation']),
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $childQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Installation location?',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $parentQuestion->id,
            'depends_on_answer' => ['Installation'],
            'dependency_logic' => 'contains',
        ]);

        // Should show when answer contains 'Installation'
        $this->assertTrue($childQuestion->evaluateDependency(['Cleaning', 'Installation']));
        
        // Should not show when answer doesn't contain 'Installation'
        $this->assertFalse($childQuestion->evaluateDependency(['Cleaning', 'Repair']));
    }

    /** @test */
    public function circular_dependency_is_detected()
    {
        $question1 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Question 1',
            'type' => 'text',
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $question2 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Question 2',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $question1->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'equals',
        ]);

        // Try to make question1 depend on question2 (circular)
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Circular dependency detected');
        
        $this->dependencyService->validateDependency(
            $question1,
            $question2->id,
            ['Yes'],
            'equals'
        );
    }

    /** @test */
    public function dependency_must_reference_earlier_question()
    {
        $question1 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Question 1',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
        ]);

        $question2 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Question 2',
            'type' => 'text',
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        // Try to make question2 (order 1) depend on question1 (order 2)
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Dependency question must come before this question in order');
        
        $this->dependencyService->validateDependency(
            $question2,
            $question1->id,
            ['Yes'],
            'equals'
        );
    }

    /** @test */
    public function visible_questions_filtered_by_dependencies()
    {
        $q1 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Need installation?',
            'type' => 'select',
            'options' => json_encode(['Yes', 'No']),
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $q2 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Installation type?',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $q1->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'equals',
        ]);

        $q3 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Additional notes?',
            'type' => 'text',
            'required' => false,
            'order' => 3,
            'is_active' => true,
        ]);

        // When answer is 'Yes', should show q1, q2, q3
        $answers = [$q1->id => 'Yes'];
        $visible = $this->dependencyService->getVisibleQuestions($this->service->id, $answers);
        $this->assertCount(3, $visible);

        // When answer is 'No', should show only q1, q3 (q2 hidden)
        $answers = [$q1->id => 'No'];
        $visible = $this->dependencyService->getVisibleQuestions($this->service->id, $answers);
        $this->assertCount(2, $visible);
        $this->assertFalse($visible->contains('id', $q2->id));
    }

    /** @test */
    public function question_with_dependents_cannot_be_deleted()
    {
        $parentQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Parent question',
            'type' => 'text',
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $childQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Child question',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $parentQuestion->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'equals',
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('other question(s) depend on it');
        
        $this->dependencyService->canBeDeleted($parentQuestion);
    }

    /** @test */
    public function dependency_chain_is_retrieved_correctly()
    {
        $q1 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Q1',
            'type' => 'text',
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $q2 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Q2',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $q1->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'equals',
        ]);

        $q3 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Q3',
            'type' => 'text',
            'required' => true,
            'order' => 3,
            'is_active' => true,
            'depends_on_question_id' => $q2->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'equals',
        ]);

        $chain = $this->dependencyService->getDependencyChain($q3);
        
        $this->assertCount(2, $chain);
        $this->assertEquals($q1->id, $chain[0]);
        $this->assertEquals($q2->id, $chain[1]);
    }

    /** @test */
    public function dependency_can_be_cleared()
    {
        $parentQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Parent',
            'type' => 'text',
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $childQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Child',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $parentQuestion->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'equals',
        ]);

        $this->assertTrue($childQuestion->hasDependency());

        $this->dependencyService->clearDependency($childQuestion);
        $childQuestion->refresh();

        $this->assertFalse($childQuestion->hasDependency());
        $this->assertNull($childQuestion->depends_on_question_id);
    }

    /** @test */
    public function wizard_api_returns_visible_questions_only()
    {
        $q1 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Need installation?',
            'type' => 'select',
            'options' => json_encode(['Yes', 'No']),
            'required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $q2 = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Installation details?',
            'type' => 'text',
            'required' => true,
            'order' => 2,
            'is_active' => true,
            'depends_on_question_id' => $q1->id,
            'depends_on_answer' => ['Yes'],
            'dependency_logic' => 'equals',
        ]);

        // Request with answer 'No' - should not include q2
        $response = $this->getJson("/api/services/{$this->service->id}/wizard/questions?answers[{$q1->id}]=No");
        
        $response->assertStatus(200);
        $data = $response->json('data');
        
        $this->assertCount(1, $data);
        $this->assertEquals($q1->id, $data[0]['id']);
    }
}
