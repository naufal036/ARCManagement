<?php

namespace Database\Factories;

use App\Models\DokumenProyek;
use App\Models\VersiDokumen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VersiDokumen>
 */
class VersiDokumenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileName = fake()->word().'.pdf';
        $storageName = fake()->uuid().'.pdf';

        return [
            'dokumen_proyek_id' => DokumenProyek::factory(),
            'nomor_versi' => 1,
            'nama_file_asli' => $fileName,
            'nama_file_storage' => $storageName,
            'path_file' => 'dokumen-proyek/'.fake()->uuid().'/'.$storageName,
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'ekstensi' => 'pdf',
            'ukuran_file' => fake()->numberBetween(1024, 1048576),
            'checksum_sha256' => hash('sha256', fake()->uuid()),
            'catatan' => fake()->optional()->sentence(),
            'user_id' => null,
        ];
    }
}
