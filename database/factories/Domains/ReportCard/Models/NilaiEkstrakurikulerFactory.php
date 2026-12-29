<?php

namespace Database\Factories\Domains\ReportCard\Models;

use App\Domains\Administration\Models\Siswa;
use App\Domains\ReportCard\Models\Ekstrakurikuler;
use App\Domains\ReportCard\Models\NilaiEkstrakurikuler;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NilaiEkstrakurikuler>
 */
class NilaiEkstrakurikulerFactory extends Factory
{
    protected $model = NilaiEkstrakurikuler::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'siswa_id' => Siswa::factory(),
            'ekstrakurikuler_id' => Ekstrakurikuler::factory(),
            'predikat' => 'Baik',
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}
