<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserJabatan>
 */
class UserJabatanFactory extends Factory
{
    protected $model = UserJabatan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'jabatan_id' => Jabatan::factory(),
            'sekolah_id' => Sekolah::factory(),
            'semester_id' => Semester::factory(),
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => null,
            'status' => 'aktif',
        ];
    }
}
