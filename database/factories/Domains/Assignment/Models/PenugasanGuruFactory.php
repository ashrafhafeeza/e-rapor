<?php

namespace Database\Factories\Domains\Assignment\Models;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Assignment\Models\PenugasanGuru;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PenugasanGuru>
 */
class PenugasanGuruFactory extends Factory
{
    protected $model = PenugasanGuru::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guru_id' => Guru::factory(),
            'sekolah_id' => Sekolah::factory(),
            'semester_id' => Semester::factory(),
            'tanggal_mulai' => now()->startOfMonth(),
            'tanggal_selesai' => now()->endOfMonth(),
            'status' => 'aktif',
        ];
    }
}
