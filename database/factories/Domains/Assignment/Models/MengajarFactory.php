<?php

namespace Database\Factories\Domains\Assignment\Models;

use App\Domains\Assignment\Models\MapelRombel;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Assignment\Models\PenugasanGuru;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mengajar>
 */
class MengajarFactory extends Factory
{
    protected $model = Mengajar::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'penugasan_guru_id' => PenugasanGuru::factory(),
            'mapel_rombel_id' => MapelRombel::factory(),
            'status' => 'aktif',
        ];
    }
}
