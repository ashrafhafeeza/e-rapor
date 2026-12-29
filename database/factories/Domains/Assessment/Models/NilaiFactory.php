<?php

namespace Database\Factories\Domains\Assessment\Models;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Assessment\Models\Nilai;
use App\Domains\Assignment\Models\Mengajar;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Nilai>
 */
class NilaiFactory extends Factory
{
    protected $model = Nilai::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mengajar_id' => Mengajar::factory(),
            'anggota_rombel_id' => AnggotaRombel::factory(),
        ];
    }
}
