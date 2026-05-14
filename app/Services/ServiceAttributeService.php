<?php
/*
 * File name: ServiceAttributeService.php
 * Last modified: 2024.02.13
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Services;

use App\Models\EService;
use App\Models\ServiceQuestion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service for handling ServiceQuestion (Service Attributes) CRUD operations
 * Implements Requirements 4.1, 4.9 from Milestone 2
 */
class ServiceAttributeService
{
    /**
     * List all attributes (questions) for a service
     * 
     * Requirement 4.1: Admin can add questions to services
     * 
     * @param EService $service
     * @return Collection
     */
    public function listAttributes(EService $service): Collection
    {
        return $service->serviceQuestions()
            ->orderBy('order')
            ->get();
    }

    /**
     * Create a new attribute (question) for a service
     * 
     * Requirement 4.1: Admin can add questions to services
     * Requirements 4.2, 4.7, 4.8: Validation handled by FormRequest
     * 
     * @param EService $service
     * @param array $data
     * @return ServiceQuestion
     * @throws \Exception
     */
    public function createAttribute(EService $service, array $data): ServiceQuestion
    {
        DB::beginTransaction();
        try {
            // Get the next order position
            $nextOrder = $service->serviceQuestions()->max('order') + 1;

            // Create the service question
            $question = new ServiceQuestion();
            $question->e_service_id = $service->id;
            $question->question = $data['question'];
            $question->type = $data['type'];
            $question->options = $data['options'] ?? null;
            $question->validation_rules = $data['validation_rules'] ?? null;
            $question->required = $data['required'] ?? false;
            $question->order = $data['order'] ?? $nextOrder;
            $question->save();

            DB::commit();

            Log::info('Service attribute created', [
                'service_id' => $service->id,
                'question_id' => $question->id,
                'question' => $question->question,
            ]);

            return $question;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create service attribute', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Update an existing attribute (question)
     *
     * Requirement 4.1: Admin can modify questions
     * Requirements 4.2, 4.7, 4.8: Validation handled by FormRequest
     * BR-SQ-05: Question changes apply only to new bookings
     *
     * @param ServiceQuestion $question
     * @param array $data
     * @return ServiceQuestion
     * @throws \Exception
     */
    public function updateAttribute(ServiceQuestion $question, array $data): ServiceQuestion
    {
        DB::beginTransaction();
        try {
            // Update question fields
            if (isset($data['question'])) {
                $question->question = $data['question'];
            }
            if (isset($data['type'])) {
                $question->type = $data['type'];
            }
            if (isset($data['options'])) {
                $question->options = $data['options'];
            }
            if (isset($data['validation_rules'])) {
                $question->validation_rules = $data['validation_rules'];
            }
            if (isset($data['required'])) {
                $question->required = $data['required'];
            }
            if (isset($data['order'])) {
                $question->order = $data['order'];
            }

            $question->save();

            DB::commit();

            Log::info('Service attribute updated', [
                'question_id' => $question->id,
                'service_id' => $question->e_service_id,
            ]);

            return $question->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update service attribute', [
                'question_id' => $question->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Delete an attribute (question)
     *
     * Requirement 4.1: Admin can remove questions
     * BR-SQ-04: Cannot delete questions referenced in existing bookings
     *
     * @param ServiceQuestion $question
     * @return bool
     * @throws \Exception
     */
    public function deleteAttribute(ServiceQuestion $question): bool
    {
        DB::beginTransaction();
        try {
            // Check if question is referenced in any bookings
            $bookingReferences = \App\Models\BookingAnswer::where('service_question_id', $question->id)->exists();
            if ($bookingReferences) {
                throw new \Exception("Cannot delete question '{$question->question}' because it is referenced in existing bookings.");
            }

            $questionId = $question->id;
            $serviceId = $question->e_service_id;
            $questionText = $question->question;

            // Delete the question
            $question->delete();

            DB::commit();

            Log::info('Service attribute deleted', [
                'question_id' => $questionId,
                'service_id' => $serviceId,
                'question' => $questionText,
            ]);

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete service attribute', [
                'question_id' => $question->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Reorder attributes (questions) for a service
     * 
     * Requirement 4.9: Enforce question ordering using integer position field
     * 
     * @param EService $service
     * @param array $positions Array of ['question_id' => order_value]
     * @return void
     * @throws \Exception
     */
    public function reorderAttributes(EService $service, array $positions): void
    {
        DB::beginTransaction();
        try {
            foreach ($positions as $questionId => $order) {
                $question = ServiceQuestion::where('id', $questionId)
                    ->where('e_service_id', $service->id)
                    ->first();

                if ($question) {
                    $question->order = $order;
                    $question->save();
                }
            }

            DB::commit();

            Log::info('Service attributes reordered', [
                'service_id' => $service->id,
                'positions' => $positions,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reorder service attributes', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
