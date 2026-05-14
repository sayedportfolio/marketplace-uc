<?php

namespace Database\Factories;

use App\Models\Pincode;
use Illuminate\Database\Eloquent\Factories\Factory;

class PincodeFactory extends Factory
{
    protected $model = Pincode::class;

    public function definition()
    {
        return [
            'pincode' => $this->faker->unique()->numerify('####'),
            'area_name' => $this->faker->city,
            'city' => $this->faker->city,
            'district' => $this->faker->state,
            'state' => $this->faker->state,
            'is_active' => true,
        ];
    }
}
