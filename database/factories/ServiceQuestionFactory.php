<?php
/*
 * File name: ServiceQuestionFactory.php
 * Last modified: 2024.02.13
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace Database\Factories;

use App\Models\EService;
use App\Models\ServiceQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class ServiceQuestionFactory
 * @package Database\Factories
 */
class ServiceQuestionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ServiceQuestion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $questions = [
            'What is your property type?',
            'How many rooms need service?',
            'What is the urgency level?',
            'Do you have pets?',
            'What is the approximate square footage?',
            'When would you like the service?',
            'Any special requirements?',
            'What is your preferred time slot?',
        ];

        $types = ['text', 'number', 'select', 'multiselect'];
        $type = $this->faker->randomElement($types);

        $options = null;
        if (in_array($type, ['select', 'multiselect'])) {
            $options = json_encode([
                'Option 1',
                'Option 2',
                'Option 3',
            ]);
        }

        return [
            'question' => $this->faker->randomElement($questions),
            'type' => $type,
            'options' => $options,
            'required' => $this->faker->boolean,
            'e_service_id' => EService::factory(),
            'order' => $this->faker->numberBetween(0, 10),
            'pricing_impact' => false,
            'price_modifier_type' => null,
            'price_modifier_value' => null,
        ];
    }
    
    /**
     * Indicate that the question has pricing impact
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function withPricingImpact(): Factory
    {
        $modifierTypes = ['percentage', 'fixed', 'multiplier'];
        $modifierType = $this->faker->randomElement($modifierTypes);
        
        $modifierValue = match($modifierType) {
            'percentage' => $this->faker->randomFloat(2, 5, 50), // 5% to 50%
            'fixed' => $this->faker->randomFloat(2, 10, 100), // $10 to $100
            'multiplier' => $this->faker->randomFloat(2, 1.5, 3), // 1.5x to 3x
        };
        
        return $this->state(function (array $attributes) use ($modifierType, $modifierValue) {
            return [
                'pricing_impact' => true,
                'price_modifier_type' => $modifierType,
                'price_modifier_value' => $modifierValue,
            ];
        });
    }
}
