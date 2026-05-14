<?php

namespace App\Services;

use App\Models\ServiceQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Class QuestionDependencyService
 * @package App\Services
 * 
 * Handles question dependency logic including validation,
 * circular dependency detection, and conditional question filtering.
 */
class QuestionDependencyService
{
    /**
     * Validate dependency configuration
     * 
     * @param ServiceQuestion $question
     * @param int|null $dependsOnQuestionId
     * @param mixed $dependsOnAnswer
     * @param string $dependencyLogic
     * @return bool
     * @throws \Exception
     */
    public function validateDependency(
        ServiceQuestion $question,
        ?int $dependsOnQuestionId,
        $dependsOnAnswer,
        string $dependencyLogic
    ): bool {
        // If no dependency, validation passes
        if (is_null($dependsOnQuestionId)) {
            return true;
        }

        // Check if parent question exists
        $parentQuestion = ServiceQuestion::find($dependsOnQuestionId);
        if (!$parentQuestion) {
            throw new \Exception('Parent question not found');
        }

        // Check if parent question belongs to same service
        if ($parentQuestion->e_service_id !== $question->e_service_id) {
            throw new \Exception('Dependency question must belong to the same service');
        }

        // Check if parent question comes before this question
        if ($parentQuestion->order >= $question->order) {
            throw new \Exception('Dependency question must come before this question in order');
        }

        // Validate dependency logic
        if (!in_array($dependencyLogic, ['equals', 'not_equals', 'contains', 'not_contains'])) {
            throw new \Exception('Invalid dependency logic. Must be: equals, not_equals, contains, or not_contains');
        }

        // Validate depends_on_answer is not empty
        if (empty($dependsOnAnswer)) {
            throw new \Exception('Dependency answer cannot be empty');
        }

        // Check for circular dependencies
        if ($this->detectCircularDependency($question, $dependsOnQuestionId)) {
            throw new \Exception('Circular dependency detected. Question cannot depend on itself directly or indirectly');
        }

        return true;
    }

    /**
     * Detect circular dependencies
     * 
     * @param ServiceQuestion $question
     * @param int $dependsOnQuestionId
     * @return bool
     */
    public function detectCircularDependency(ServiceQuestion $question, int $dependsOnQuestionId): bool
    {
        $visited = [];
        $currentId = $dependsOnQuestionId;

        // Traverse dependency chain
        while ($currentId) {
            // If we've seen this ID before, it's a cycle
            if (in_array($currentId, $visited)) {
                return true;
            }

            // If we've reached the original question, it's a cycle
            if ($currentId === $question->id) {
                return true;
            }

            $visited[] = $currentId;

            // Get next question in chain
            $nextQuestion = ServiceQuestion::find($currentId);
            if (!$nextQuestion || !$nextQuestion->depends_on_question_id) {
                break;
            }

            $currentId = $nextQuestion->depends_on_question_id;
        }

        return false;
    }

    /**
     * Evaluate dependency for a question based on answers
     * 
     * @param ServiceQuestion $question
     * @param array $answers Key-value pairs of question_id => answer
     * @return bool
     */
    public function evaluateDependency(ServiceQuestion $question, array $answers): bool
    {
        if (!$question->hasDependency()) {
            return true;
        }

        $parentQuestionId = $question->depends_on_question_id;
        $parentAnswer = $answers[$parentQuestionId] ?? null;

        // If parent question hasn't been answered yet, don't show this question
        if ($parentAnswer === null) {
            return false;
        }

        return $question->evaluateDependency($parentAnswer);
    }

    /**
     * Get visible questions for a service based on answers
     * 
     * @param int $serviceId
     * @param array $answers Key-value pairs of question_id => answer
     * @return Collection
     */
    public function getVisibleQuestions(int $serviceId, array $answers = []): Collection
    {
        // Get all active questions for the service, ordered
        $allQuestions = ServiceQuestion::where('e_service_id', $serviceId)
            ->active()
            ->orderBy('order')
            ->get();

        // Filter questions based on dependencies
        $visibleQuestions = $allQuestions->filter(function ($question) use ($answers) {
            return $this->evaluateDependency($question, $answers);
        });

        return $visibleQuestions->values();
    }

    /**
     * Get dependency chain for a question
     * 
     * @param ServiceQuestion $question
     * @return array Array of question IDs in dependency chain
     */
    public function getDependencyChain(ServiceQuestion $question): array
    {
        $chain = [];
        $currentQuestion = $question;

        while ($currentQuestion && $currentQuestion->depends_on_question_id) {
            $chain[] = $currentQuestion->depends_on_question_id;
            $currentQuestion = $currentQuestion->dependsOn;
        }

        return array_reverse($chain);
    }

    /**
     * Get all questions that depend on a given question
     * 
     * @param ServiceQuestion $question
     * @return Collection
     */
    public function getDependentQuestions(ServiceQuestion $question): Collection
    {
        return $question->dependentQuestions()
            ->with('dependentQuestions')
            ->get();
    }

    /**
     * Check if a question can be deleted (no dependent questions)
     * 
     * @param ServiceQuestion $question
     * @return bool
     * @throws \Exception
     */
    public function canBeDeleted(ServiceQuestion $question): bool
    {
        $dependentCount = $question->dependentQuestions()->count();
        
        if ($dependentCount > 0) {
            throw new \Exception("Cannot delete question. {$dependentCount} other question(s) depend on it.");
        }

        return true;
    }

    /**
     * Clear dependency for a question
     * 
     * @param ServiceQuestion $question
     * @return void
     */
    public function clearDependency(ServiceQuestion $question): void
    {
        $question->update([
            'depends_on_question_id' => null,
            'depends_on_answer' => null,
            'dependency_logic' => 'equals',
        ]);

        Log::info('Question dependency cleared', [
            'question_id' => $question->id,
            'service_id' => $question->e_service_id,
        ]);
    }
}
