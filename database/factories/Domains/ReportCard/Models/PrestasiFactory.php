<?php

namespace Database\Factories\Domains\ReportCard\Models;

use App\Domains\Administration\Models\Siswa;
use App\Domains\ReportCard\Models\Prestasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prestasi>
 */
class PrestasiFactory extends Factory
{
    protected $model = Prestasi::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'siswa_id' => Siswa::factory(),
            'nama_prestasi' => fake()->sentence(3),
            'tingkat' => 'Kabupaten',
            'penyelenggara' => fake()->company(),
            'tahun' => (int) now()->format('Y'),
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}
