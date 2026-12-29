<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sekolah>
 */
class SekolahFactory extends Factory
{
    protected $model = Sekolah::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenjang_id' => Jenjang::factory(),
            'nama_sekolah' => fake()->company().' School',
            'npsn' => fake()->unique()->numerify('########'),
            'alamat' => fake()->address(),
            'status' => 'aktif',
        ];
    }
}
