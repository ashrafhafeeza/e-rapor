<?php

namespace Database\Seeders;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use Illuminate\Database\Seeder;

class KelasSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'SD' => range(1, 6),
            'SMP' => range(7, 9),
            'SMA' => range(10, 12),
            'SMK' => range(10, 12),
        ] as $kodeJenjang => $levels) {
            $jenjang = Jenjang::query()->where('kode_jenjang', $kodeJenjang)->firstOrFail();

            foreach ($levels as $level) {
                Kelas::query()->firstOrCreate(
                    ['jenjang_id' => $jenjang->getKey(), 'tingkat' => $level],
                    [
                        'nama_kelas' => 'Kelas '.$level,
                        'status' => 'aktif',
                    ],
                );
            }
        }
    }
}
