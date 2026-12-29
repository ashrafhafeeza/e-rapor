<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Siswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Siswa>
 */
class SiswaFactory extends Factory
{
    protected $model = Siswa::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sekolah_id' => Sekolah::factory(),
            'nis' => fake()->unique()->numerify('########'),
            'nama' => fake()->name(),
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'status' => 'aktif',
        ];
    }
}
