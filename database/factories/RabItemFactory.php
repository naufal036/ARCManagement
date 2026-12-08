<?php

namespace Database\Factories;

use App\Models\Rab;
use App\Models\RabItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RabItem>
 */
class RabItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rab_id' => Rab::factory(),
            'menu_key' => 'menu_1',
            'uraian_pekerjaan' => fake()->sentence(5),
            'nominal_biaya' => fake()->randomFloat(2, 0, 100000000),
            'urutan' => 0,
        ];
    }
}
