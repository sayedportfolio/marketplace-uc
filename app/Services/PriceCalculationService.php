<?php

namespace App\Services;

use App\Models\EService;
use App\Models\ServiceQuestion;
use Illuminate\Support\Collection;

/**
 * Class PriceCalculationService
 * 
 * Handles dynamic price calculation based on service wizard answers
 * Implements BRD Section 6.4.9, 6.4.9.1, 6.4.9.2, 8.2.7.1
 * 
 * @package App\Services
 */
class PriceCalculationService
{
    /**
     * Calculate estimated price based on wizard answers
     * 
     * @param EService $service
     * @param array $wizardAnswers - Array of question_id => answer
     * @param int $durationMinutes - Service duration in minutes (for hourly/per_minute calculations)
     * @return array - Contains base_price, estimated_price, modifiers, transparency_message
     */
    public function calculateEstimatedPrice(EService $service, array $wizardAnswers, int $durationMinutes = 60): array
    {
        $basePrice = (float) $service->price;
        $runningTotal = $basePrice;
        $appliedModifiers = [];
        
        // Get questions with pricing impact enabled, ordered by order_index
        $pricingQuestions = ServiceQuestion::where('e_service_id', $service->id)
            ->where('pricing_impact', true)
            ->orderBy('order')
            ->get();
        
        foreach ($pricingQuestions as $question) {
            // Skip if no answer provided for this question
            if (!isset($wizardAnswers[$question->id])) {
                continue;
            }
            
            $answer = $wizardAnswers[$question->id];
            $modifierType = $question->price_modifier_type;
            $modifierValue = (float) $question->price_modifier_value;
            $modifierUnit = $question->price_modifier_unit ?? 'fixed';
            
            // Store price before modification
            $previousTotal = $runningTotal;
            
            // Calculate unit-adjusted modifier value
            $adjustedModifierValue = $this->calculateUnitAdjustedValue(
                $modifierValue,
                $modifierUnit,
                $durationMinutes
            );
            
            // Apply modifier based on type
            switch ($modifierType) {
                case 'percentage':
                    $runningTotal = $this->applyPercentageModifier($runningTotal, $adjustedModifierValue);
                    break;
                    
                case 'fixed':
                    $runningTotal = $this->applyFixedModifier($runningTotal, $adjustedModifierValue);
                    break;
                    
                case 'multiplier':
                    $runningTotal = $this->applyMultiplierModifier($runningTotal, $adjustedModifierValue);
                    break;
            }
            
            // Track applied modifier for transparency
            $appliedModifiers[] = [
                'question_id' => $question->id,
                'question_text' => $question->question,
                'answer' => $answer,
                'modifier_type' => $modifierType,
                'modifier_value' => $modifierValue,
                'modifier_unit' => $modifierUnit,
                'duration_minutes' => $durationMinutes,
                'adjusted_modifier_value' => round($adjustedModifierValue, 2),
                'price_before' => round($previousTotal, 2),
                'price_after' => round($runningTotal, 2),
                'amount_changed' => round($runningTotal - $previousTotal, 2),
            ];
        }
        
        return [
            'base_price' => round($basePrice, 2),
            'estimated_price' => round($runningTotal, 2),
            'duration_minutes' => $durationMinutes,
            'modifiers' => $appliedModifiers,
            'transparency_message' => 'Price may vary based on service details',
        ];
    }
    
    /**
     * Calculate unit-adjusted modifier value based on duration
     * 
     * @param float $baseValue - Base modifier value
     * @param string $unit - Unit type: fixed, hourly, per_minute
     * @param int $durationMinutes - Duration in minutes
     * @return float - Adjusted value
     */
    protected function calculateUnitAdjustedValue(float $baseValue, string $unit, int $durationMinutes): float
    {
        switch ($unit) {
            case 'hourly':
                // Convert hourly rate to total based on duration
                // Example: $25/hour for 90 minutes = $25 * (90/60) = $37.50
                return $baseValue * ($durationMinutes / 60);
                
            case 'per_minute':
                // Multiply per-minute rate by duration
                // Example: $2/minute for 30 minutes = $2 * 30 = $60
                return $baseValue * $durationMinutes;
                
            case 'fixed':
            default:
                // Fixed amount doesn't change with duration
                return $baseValue;
        }
    }
    
    /**
     * Apply percentage modifier to price
     * Formula: price + (price × percentage / 100)
     * 
     * @param float $basePrice
     * @param float $percentage - Percentage value (e.g., 10 for 10%)
     * @return float
     */
    public function applyPercentageModifier(float $basePrice, float $percentage): float
    {
        return $basePrice + ($basePrice * ($percentage / 100));
    }
    
    /**
     * Apply fixed amount modifier to price
     * Formula: price + fixed_amount
     * 
     * @param float $currentPrice
     * @param float $amount - Fixed amount to add (can be negative)
     * @return float
     */
    public function applyFixedModifier(float $currentPrice, float $amount): float
    {
        return $currentPrice + $amount;
    }
    
    /**
     * Apply multiplier modifier to price
     * Formula: price × multiplier
     * 
     * @param float $currentPrice
     * @param float $multiplier - Multiplication factor (e.g., 2 for double)
     * @return float
     */
    public function applyMultiplierModifier(float $currentPrice, float $multiplier): float
    {
        return $currentPrice * $multiplier;
    }
    
    /**
     * Get detailed price breakdown for transparency
     * 
     * @param EService $service
     * @param array $wizardAnswers
     * @return array
     */
    public function getPriceBreakdown(EService $service, array $wizardAnswers): array
    {
        $calculation = $this->calculateEstimatedPrice($service, $wizardAnswers);
        
        return [
            'breakdown' => [
                'base_price' => $calculation['base_price'],
                'modifiers' => $calculation['modifiers'],
                'total' => $calculation['estimated_price'],
            ],
            'display_message' => $calculation['transparency_message'],
        ];
    }
    
    /**
     * Validate wizard answers have all required pricing questions answered
     * 
     * @param EService $service
     * @param array $wizardAnswers
     * @return bool
     * @throws \Exception
     */
    public function validatePricingAnswers(EService $service, array $wizardAnswers): bool
    {
        $requiredPricingQuestions = ServiceQuestion::where('e_service_id', $service->id)
            ->where('pricing_impact', true)
            ->where('required', true)
            ->get();
        
        foreach ($requiredPricingQuestions as $question) {
            if (!isset($wizardAnswers[$question->id]) || empty($wizardAnswers[$question->id])) {
                throw new \Exception("Required pricing question '{$question->question}' must be answered");
            }
        }
        
        return true;
    }
}
