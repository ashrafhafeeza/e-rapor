<?php

namespace Database\Factories\Domains\Assessment\Models;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Assessment\Models\KomponenPenilaian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KomponenPenilaian>
 */
class KomponenPenilaianFactory extends Factory
{
    protected $model = KomponenPenilaian::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenjang_id' => Jenjang::factory(),
            'nama_komponen' => 'Komponen '.fake()->unique()->word(),
            'bobot' => fake()->numberBetween(10, 90),
            'keterangan' => fake()->sentence(),
        ];
    }
}
