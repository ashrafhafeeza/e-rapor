<?php

namespace Database\Factories\Domains\Assignment\Models;

use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Semester;
use App\Domains\Assignment\Models\MapelRombel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MapelRombel>
 */
class MapelRombelFactory extends Factory
{
    protected $model = MapelRombel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mapel_id' => Mapel::factory(),
            'rombel_id' => Rombel::factory(),
            'semester_id' => Semester::factory(),
            'nilai_kkm' => null,
            'status_kkm' => 'nonaktif',
            'status' => 'aktif',
        ];
    }
}
