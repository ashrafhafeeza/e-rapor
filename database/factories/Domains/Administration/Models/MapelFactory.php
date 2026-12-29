<?php

namespace Database\Factories\Domains\Administration\Models;

use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Mapel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mapel>
 */
class MapelFactory extends Factory
{
    protected $model = Mapel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kategori_mapel_id' => KategoriMapel::factory(),
            'jenjang_id' => fn (array $attributes): int => (int) KategoriMapel::query()
                ->whereKey($attributes['kategori_mapel_id'])
                ->value('jenjang_id'),
            'kode_mapel' => fake()->unique()->bothify('MP-####'),
            'nama_mapel' => 'Mata Pelajaran '.fake()->unique()->word(),
            'deskripsi' => fake()->sentence(),
            'status' => 'aktif',
        ];
    }
}
