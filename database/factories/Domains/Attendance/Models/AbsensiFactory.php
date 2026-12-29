<?php

namespace Database\Factories\Domains\Attendance\Models;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Semester;
use App\Domains\Attendance\Models\Absensi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Absensi>
 */
class AbsensiFactory extends Factory
{
    protected $model = Absensi::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'anggota_rombel_id' => AnggotaRombel::factory(),
            'semester_id' => Semester::factory(),
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
            'total_hadir' => 0,
        ];
    }
}
