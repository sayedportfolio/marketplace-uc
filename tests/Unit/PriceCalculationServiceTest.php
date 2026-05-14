<?php

namespace Tests\Unit;

use App\Models\EService;
use App\Models\ServiceQuestion;
use App\Services\PriceCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Class PriceCalculationServiceTest
 * 
 * Tests for PriceCalculationService
 * Covers BRD Section 6.4.9.1 - Price Calculation Logic
 * 
 * @package Tests\Unit
 */
class PriceCalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    private $priceCalculationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->priceCalculationService = new PriceCalculationService();
    }

    /** @test */
    public function it_calculates_price_with_percentage_modifier()
    {
        // Test: +10% on $100 base = $110
        $result = $this->priceCalculationService->applyPercentageModifier(100.00, 10.00);
        $this->assertEquals(110.00, $result);

        // Test: -5% on $100 base = $95
        $result = $this->priceCalculationService->applyPercentageModifier(100.00, -5.00);
        $this->assertEquals(95.00, $result);

        // Test: +50% on $200 base = $300
        $result = $this->priceCalculationService->applyPercentageModifier(200.00, 50.00);
        $this->assertEquals(300.00, $result);
    }

    /** @test */
    public function it_calculates_price_with_fixed_modifier()
    {
        // Test: +$25 on $100 base = $125
        $result = $this->priceCalculationService->applyFixedModifier(100.00, 25.00);
        $this->assertEquals(125.00, $result);

        // Test: -$10 on $100 base = $90
        $result = $this->priceCalculationService->applyFixedModifier(100.00, -10.00);
        $this->assertEquals(90.00, $result);

        // Test: +$50 on $200 base = $250
        $result = $this->priceCalculationService->applyFixedModifier(200.00, 50.00);
        $this->assertEquals(250.00, $result);
    }

    /** @test */
    public function it_calculates_price_with_multiplier_modifier()
    {
        // Test: x2 on $100 base = $200
        $result = $this->priceCalculationService->applyMultiplierModifier(100.00, 2.00);
        $this->assertEquals(200.00, $result);

        // Test: x1.5 on $100 base = $150
        $result = $this->priceCalculationService->applyMultiplierModifier(100.00, 1.5);
        $this->assertEquals(150.00, $result);

        // Test: x3 on $50 base = $150
        $result = $this->priceCalculationService->applyMultiplierModifier(50.00, 3.00);
        $this->assertEquals(150.00, $result);
    }

    /** @test */
    public function it_handles_zero_base_price()
    {
        $result = $this->priceCalculationService->applyPercentageModifier(0.00, 10.00);
        $this->assertEquals(0.00, $result);

        $result = $this->priceCalculationService->applyFixedModifier(0.00, 25.00);
        $this->assertEquals(25.00, $result);

        $result = $this->priceCalculationService->applyMultiplierModifier(0.00, 2.00);
        $this->assertEquals(0.00, $result);
    }

    /** @test */
    public function it_rounds_prices_to_two_decimal_places()
    {
        // Test percentage that results in many decimals
        $result = $this->priceCalculationService->applyPercentageModifier(100.00, 33.33);
        $this->assertEquals(133.33, round($result, 2));

        // Test multiplier that results in many decimals
        $result = $this->priceCalculationService->applyMultiplierModifier(100.00, 1.333);
        $this->assertEquals(133.30, round($result, 2));
    }

    /** @test */
    public function it_calculates_estimated_price_with_no_pricing_questions()
    {
        // Create service with base price
        $service = EService::factory()->create(['price' => 100.00]);

        // No pricing questions
        $wizardAnswers = [];

        $result = $this->priceCalculationService->calculateEstimatedPrice($service, $wizardAnswers);

        $this->assertEquals(100.00, $result['base_price']);
        $this->assertEquals(100.00, $result['estimated_price']);
        $this->assertEmpty($result['modifiers']);
        $this->assertEquals('Price may vary based on service details', $result['transparency_message']);
    }

    /** @test */
    public function it_calculates_estimated_price_with_single_percentage_modifier()
    {
        // Create service
        $service = EService::factory()->create(['price' => 100.00]);

        // Create pricing question with +10% modifier
        $question = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'question' => 'How many hours?',
            'type' => 'number',
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'percentage',
            'price_modifier_value' => 10.00,
        ]);

        $wizardAnswers = [$question->id => '2 hours'];

        $result = $this->priceCalculationService->calculateEstimatedPrice($service, $wizardAnswers);

        $this->assertEquals(100.00, $result['base_price']);
        $this->assertEquals(110.00, $result['estimated_price']);
        $this->assertCount(1, $result['modifiers']);
        $this->assertEquals(10.00, $result['modifiers'][0]['amount_changed']);
    }

    /** @test */
    public function it_calculates_estimated_price_with_multiple_modifiers()
    {
        // Create service
        $service = EService::factory()->create(['price' => 100.00]);

        // Create multiple pricing questions
        $question1 = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'question' => 'How many hours?',
            'type' => 'number',
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'percentage',
            'price_modifier_value' => 10.00, // +10% = $110
        ]);

        $question2 = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'question' => 'Need extra materials?',
            'type' => 'select',
            'order' => 2,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 25.00, // +$25 = $135
        ]);

        $wizardAnswers = [
            $question1->id => '2 hours',
            $question2->id => 'Yes',
        ];

        $result = $this->priceCalculationService->calculateEstimatedPrice($service, $wizardAnswers);

        $this->assertEquals(100.00, $result['base_price']);
        $this->assertEquals(135.00, $result['estimated_price']);
        $this->assertCount(2, $result['modifiers']);
    }

    /** @test */
    public function it_skips_questions_without_answers()
    {
        // Create service
        $service = EService::factory()->create(['price' => 100.00]);

        // Create pricing question
        $question = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'question' => 'How many hours?',
            'type' => 'number',
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'percentage',
            'price_modifier_value' => 10.00,
        ]);

        // No answer provided
        $wizardAnswers = [];

        $result = $this->priceCalculationService->calculateEstimatedPrice($service, $wizardAnswers);

        // Price should remain unchanged
        $this->assertEquals(100.00, $result['base_price']);
        $this->assertEquals(100.00, $result['estimated_price']);
        $this->assertEmpty($result['modifiers']);
    }

    /** @test */
    public function it_applies_modifiers_in_question_order()
    {
        // Create service
        $service = EService::factory()->create(['price' => 100.00]);

        // Create questions with specific order
        $question1 = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'percentage',
            'price_modifier_value' => 10.00, // First: $100 + 10% = $110
        ]);

        $question2 = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'order' => 2,
            'pricing_impact' => true,
            'price_modifier_type' => 'multiplier',
            'price_modifier_value' => 2.00, // Second: $110 × 2 = $220
        ]);

        $wizardAnswers = [
            $question1->id => 'answer1',
            $question2->id => 'answer2',
        ];

        $result = $this->priceCalculationService->calculateEstimatedPrice($service, $wizardAnswers);

        $this->assertEquals(100.00, $result['base_price']);
        $this->assertEquals(220.00, $result['estimated_price']);
    }

    /** @test */
    public function it_generates_price_breakdown()
    {
        // Create service
        $service = EService::factory()->create(['price' => 100.00]);

        // Create pricing question
        $question = ServiceQuestion::factory()->create([
            'e_service_id' => $service->id,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 25.00,
        ]);

        $wizardAnswers = [$question->id => 'Yes'];

        $result = $this->priceCalculationService->getPriceBreakdown($service, $wizardAnswers);

        $this->assertArrayHasKey('breakdown', $result);
        $this->assertArrayHasKey('display_message', $result);
        $this->assertEquals(100.00, $result['breakdown']['base_price']);
        $this->assertEquals(125.00, $result['breakdown']['total']);
        $this->assertNotEmpty($result['breakdown']['modifiers']);
    }
}
