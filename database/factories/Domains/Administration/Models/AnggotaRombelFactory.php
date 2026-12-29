<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Siswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnggotaRombel>
 */
class AnggotaRombelFactory extends Factory
{
    protected $model = AnggotaRombel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rombel_id' => Rombel::factory(),
            'siswa_id' => Siswa::factory(),
            'status' => 'aktif',
        ];
    }
}
