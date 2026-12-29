<?php

namespace Database\Factories\Domains\Assessment\Models;

use App\Domains\Assessment\Models\DetailNilai;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assessment\Models\Nilai;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailNilai>
 */
class DetailNilaiFactory extends Factory
{
    protected $model = DetailNilai::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nilai_id' => Nilai::factory(),
            'komponen_penilaian_id' => KomponenPenilaian::factory(),
            'nilai' => fake()->randomFloat(2, 0, 100),
        ];
    }
}
