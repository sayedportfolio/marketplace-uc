<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EProvider;
use App\Models\EService;
use App\Models\ServiceQuestion;
use App\Services\PriceCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceModifierUnitTest extends TestCase
{
    use RefreshDatabase;

    protected EService $service;
    protected PriceCalculationService $priceService;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::factory()->create();
        $provider = EProvider::factory()->create();
        
        $this->service = EService::factory()->create([
            'e_provider_id' => $provider->id,
            'price' => 100.00,
        ]);
        $this->service->categories()->attach($category->id);

        $this->priceService = app(PriceCalculationService::class);
    }

    /** @test */
    public function fixed_unit_does_not_change_with_duration()
    {
        $question = ServiceQuestion::create([
            'question' => 'Add extra service?',
            'type' => 'select',
            'options' => json_encode(['Yes', 'No']),
            'e_service_id' => $this->service->id,
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 25.00,
            'price_modifier_unit' => 'fixed',
        ]);

        $result60 = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$question->id => 'Yes'],
            60
        );

        $result120 = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$question->id => 'Yes'],
            120
        );

        $this->assertEquals(125.00, $result60['estimated_price']);
        $this->assertEquals(125.00, $result120['estimated_price']);
    }

    /** @test */
    public function hourly_unit_calculates_based_on_duration()
    {
        $question = ServiceQuestion::create([
            'question' => 'Hourly rate addon',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 30.00, // $30/hour
            'price_modifier_unit' => 'hourly',
        ]);

        // 60 minutes = 1 hour = $30
        $result60 = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$question->id => 'Yes'],
            60
        );
        $this->assertEquals(130.00, $result60['estimated_price']);

        // 120 minutes = 2 hours = $60
        $result120 = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$question->id => 'Yes'],
            120
        );
        $this->assertEquals(160.00, $result120['estimated_price']);

        // 90 minutes = 1.5 hours = $45
        $result90 = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$question->id => 'Yes'],
            90
        );
        $this->assertEquals(145.00, $result90['estimated_price']);
    }

    /** @test */
    public function per_minute_unit_calculates_based_on_duration()
    {
        $question = ServiceQuestion::create([
            'question' => 'Per minute addon',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 2.00, // $2/minute
            'price_modifier_unit' => 'per_minute',
        ]);

        // 30 minutes = $60
        $result30 = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$question->id => 'Yes'],
            30
        );
        $this->assertEquals(160.00, $result30['estimated_price']);

        // 45 minutes = $90
        $result45 = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$question->id => 'Yes'],
            45
        );
        $this->assertEquals(190.00, $result45['estimated_price']);
    }

    /** @test */
    public function modifier_includes_unit_information()
    {
        $question = ServiceQuestion::create([
            'question' => 'Hourly addon',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 25.00,
            'price_modifier_unit' => 'hourly',
        ]);

        $result = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$question->id => 'Yes'],
            90
        );

        $modifier = $result['modifiers'][0];
        $this->assertEquals('hourly', $modifier['modifier_unit']);
        $this->assertEquals(25.00, $modifier['modifier_value']);
        $this->assertEquals(37.50, $modifier['adjusted_modifier_value']); // 25 * (90/60)
        $this->assertEquals(90, $modifier['duration_minutes']);
    }

    /** @test */
    public function default_unit_is_fixed()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test question',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 20.00,
        ]);

        $this->assertEquals('fixed', $question->fresh()->price_modifier_unit);
    }

    /** @test */
    public function can_set_all_unit_types()
    {
        $question = ServiceQuestion::create([
            'question' => 'Test',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'price_modifier_unit' => 'hourly',
        ]);
        $this->assertEquals('hourly', $question->price_modifier_unit);

        $question->update(['price_modifier_unit' => 'per_minute']);
        $this->assertEquals('per_minute', $question->fresh()->price_modifier_unit);

        $question->update(['price_modifier_unit' => 'fixed']);
        $this->assertEquals('fixed', $question->fresh()->price_modifier_unit);
    }

    /** @test */
    public function multiple_questions_with_different_units()
    {
        $q1 = ServiceQuestion::create([
            'question' => 'Fixed addon',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 1,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 10.00,
            'price_modifier_unit' => 'fixed',
        ]);

        $q2 = ServiceQuestion::create([
            'question' => 'Hourly addon',
            'type' => 'text',
            'e_service_id' => $this->service->id,
            'order' => 2,
            'pricing_impact' => true,
            'price_modifier_type' => 'fixed',
            'price_modifier_value' => 20.00,
            'price_modifier_unit' => 'hourly',
        ]);

        $result = $this->priceService->calculateEstimatedPrice(
            $this->service,
            [$q1->id => 'Yes', $q2->id => 'Yes'],
            60
        );

        // Base: 100 + Fixed: 10 + Hourly: 20*1 = 130
        $this->assertEquals(130.00, $result['estimated_price']);
    }
}
