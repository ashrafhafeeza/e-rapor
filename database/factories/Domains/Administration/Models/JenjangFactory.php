<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\Jenjang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jenjang>
 */
class JenjangFactory extends Factory
{
    protected $model = Jenjang::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_jenjang' => fake()->unique()->bothify('LVL-###'),
            'nama_jenjang' => fake()->words(2, true),
            'deskripsi' => fake()->optional()->sentence(),
        ];
    }
}
