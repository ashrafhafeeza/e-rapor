<?php

namespace Database\Seeders;

use App\Domains\Authentication\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'IT Support Yayasan',
                'guard_name' => 'web',
                'nama_role' => 'IT Support Yayasan',
                'deskripsi' => 'Mengelola akun dan pemeliharaan sistem.',
                'status' => true,
            ],
            [
                'name' => 'Yayasan',
                'guard_name' => 'web',
                'nama_role' => 'Yayasan',
                'deskripsi' => 'Melihat data sekolah dalam cakupan yayasan.',
                'status' => true,
            ],
            [
                'name' => 'Admin Jenjang',
                'guard_name' => 'web',
                'nama_role' => 'Admin Jenjang',
                'deskripsi' => 'Mengelola jabatan, sekolah, guru, dan siswa sesuai jenjang.',
                'status' => true,
            ],
            [
                'name' => 'Waka Kurikulum',
                'guard_name' => 'web',
                'nama_role' => 'Waka Kurikulum',
                'deskripsi' => 'Mengelola konfigurasi dan penugasan akademik.',
                'status' => true,
            ],
            [
                'name' => 'Guru Mapel',
                'guard_name' => 'web',
                'nama_role' => 'Guru Mapel',
                'deskripsi' => 'Mengelola penilaian mata pelajaran yang diampu.',
                'status' => true,
            ],
            [
                'name' => 'Wali Kelas',
                'guard_name' => 'web',
                'nama_role' => 'Wali Kelas',
                'deskripsi' => 'Memeriksa kelengkapan nilai dan mengelola rapor kelas.',
                'status' => true,
            ],
            [
                'name' => 'Kepsek',
                'guard_name' => 'web',
                'nama_role' => 'Kepsek',
                'deskripsi' => 'Memvalidasi dan melihat rapor sesuai kewenangan.',
                'status' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                [
                    'name' => $role['name'],
                    'guard_name' => $role['guard_name'],
                ],
                $role
            );
        }
    }
}
