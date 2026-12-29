<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Dashboard
            'dashboard.view',

            // Pengguna
            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            // Role dan permission
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'roles.assign-permissions',
            'roles.assign-users',

            // Jabatan dan jenjang
            'positions.view',
            'positions.create',
            'positions.update',
            'positions.delete',
            'levels.view',
            'levels.create',
            'levels.update',
            'levels.delete',
            'schools.view',
            'schools.create',
            'schools.update',
            'schools.delete',

            // Guru dan siswa
            'teachers.view',
            'teachers.create',
            'teachers.update',
            'teachers.delete',
            'students.view',
            'students.create',
            'students.update',
            'students.delete',

            // Akademik dan penugasan
            'academic-years.manage',
            'semesters.manage',
            'classes.manage',
            'rombels.manage',
            'subject-categories.manage',
            'subjects.manage',
            'assignments.manage',

            // Penilaian
            'grades.view',
            'grades.create',
            'grades.update',

            // Absensi
            'attendance.view',
            'attendance.create',
            'attendance.update',

            // Rapor
            'report-cards.view',
            'report-cards.generate',
            'report-cards.validate',
            'report-cards.initial-validate',
            'student-records.view',
            'student-records.create',
            'student-records.update',
            'student-records.delete',

            // Pemeliharaan
            'backups.view',
            'backups.create',
            'backups.download',
            'backups.restore',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
