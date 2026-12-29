<?php

namespace Database\Factories\Domains\ReportCard\Models;

use App\Domains\ReportCard\Models\Ekstrakurikuler;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ekstrakurikuler>
 */
class EkstrakurikulerFactory extends Factory
{
    protected $model = Ekstrakurikuler::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_ekstrakurikuler' => 'Pramuka',
            'pembina' => fake()->name(),
            'deskripsi' => fake()->optional()->sentence(),
        ];
    }
}
