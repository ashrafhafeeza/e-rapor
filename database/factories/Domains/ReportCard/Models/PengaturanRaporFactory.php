<?php

namespace Database\Factories\Domains\ReportCard\Models;

use App\Domains\Administration\Models\Sekolah;
use App\Domains\ReportCard\Models\PengaturanRapor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PengaturanRapor>
 */
class PengaturanRaporFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sekolah_id' => Sekolah::factory(),
            'nama_kepala_sekolah' => fake()->name(),
            'nip_kepala_sekolah' => fake()->numerify('##############'),
            'tempat_terbit' => fake()->city(),
            'tanggal_terbit' => fake()->date(),
            'logo_rapor' => null,
        ];
    }
}
