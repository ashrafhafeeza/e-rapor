<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kelas>
 */
class KelasFactory extends Factory
{
    protected $model = Kelas::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenjang_id' => Jenjang::factory(),
            'tingkat' => 1,
            'nama_kelas' => 'Kelas 1',
            'status' => 'aktif',
        ];
    }
}
