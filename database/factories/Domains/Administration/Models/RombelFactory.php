<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rombel>
 */
class RombelFactory extends Factory
{
    protected $model = Rombel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sekolah_id' => Sekolah::factory(),
            'kelas_id' => Kelas::factory(),
            'semester_id' => Semester::factory(),
            'nama_rombel' => 'A',
            'kapasitas' => 36,
            'status' => 'aktif',
        ];
    }
}
