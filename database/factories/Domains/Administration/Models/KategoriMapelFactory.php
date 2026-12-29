<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\KategoriMapel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KategoriMapel>
 */
class KategoriMapelFactory extends Factory
{
    protected $model = KategoriMapel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenjang_id' => Jenjang::factory(),
            'kode_kategori' => fake()->unique()->bothify('KAT-####'),
            'nama_kategori' => 'Kategori '.fake()->unique()->word(),
            'deskripsi' => fake()->sentence(),
            'status' => 'aktif',
        ];
    }
}
