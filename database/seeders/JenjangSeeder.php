<?php

namespace Database\Seeders;

use App\Domains\Administration\Models\Jenjang;
use Illuminate\Database\Seeder;

class JenjangSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['kode_jenjang' => 'SD', 'nama_jenjang' => 'Sekolah Dasar'],
            ['kode_jenjang' => 'SMP', 'nama_jenjang' => 'Sekolah Menengah Pertama'],
            ['kode_jenjang' => 'SMA', 'nama_jenjang' => 'Sekolah Menengah Atas'],
            ['kode_jenjang' => 'SMK', 'nama_jenjang' => 'Sekolah Menengah Kejuruan'],
        ] as $jenjang) {
            Jenjang::query()->firstOrCreate(
                ['kode_jenjang' => $jenjang['kode_jenjang']],
                ['nama_jenjang' => $jenjang['nama_jenjang']],
            );
        }
    }
}
