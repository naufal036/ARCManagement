<?php

namespace Database\Factories;

use App\Models\Proyek;
use App\Models\Rab;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rab>
 */
class RabFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyek_id' => Proyek::factory(),
            'status_pengajuan' => 'draft',
            'status_validasi' => 'pending',
        ];
    }
}
