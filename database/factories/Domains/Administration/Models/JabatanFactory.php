<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\Jabatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jabatan>
 */
class JabatanFactory extends Factory
{
    protected $model = Jabatan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_jabatan' => fake()->unique()->bothify('JBT-###'),
            'nama_jabatan' => fake()->jobTitle(),
            'deskripsi' => fake()->optional()->sentence(),
        ];
    }
}
